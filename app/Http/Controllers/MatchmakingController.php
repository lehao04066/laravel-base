<?php

namespace App\Http\Controllers;

use App\Models\MatchPost;
use App\Models\Venue;
use App\Services\VietQrProService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class MatchmakingController extends Controller
{
    public function index(Request $request)
    {
        $query = MatchPost::with(['user', 'venue'])
            ->where('status', 'open')
            ->where('play_datetime', '>=', now())
            ->latest('play_datetime');

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($builder) use ($keyword) {
                $builder->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('venue', fn ($venue) => $venue->where('name', 'like', "%{$keyword}%"));
            });
        }

        if ($request->filled('level') && $request->string('level')->toString() !== 'all') {
            $query->where('target_level', $request->string('level')->toString());
        }

        if ($request->filled('venue_id')) {
            $query->where('venue_id', $request->integer('venue_id'));
        }

        if ($request->filled('play_date')) {
            $query->whereDate('play_datetime', $request->date('play_date'));
        }

        if ($request->filled('max_fee') && is_numeric($request->input('max_fee'))) {
            $query->where('fee_per_player', '<=', (float) $request->input('max_fee'));
        }

        $posts = $query->paginate(9)->withQueryString();
        $venues = Venue::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('customer.matchmaking', compact('posts', 'venues'));
    }

    public function show(MatchPost $matchPost)
    {
        $matchPost->load(['user', 'venue', 'participants.user']);
        $myParticipant = $matchPost->participants->firstWhere('user_id', Auth::id());
        $vietQrReady = collect([
            config('services.vietqr.pro.username'),
            config('services.vietqr.pro.password'),
            config('services.vietqr.pro.bank_code'),
            config('services.vietqr.account_no'),
            config('services.vietqr.account_name'),
        ])->every(fn ($value) => filled($value));

        return view('customer.matchmaking_room', compact('matchPost', 'myParticipant', 'vietQrReady'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'venue_id' => ['required', 'exists:venues,id'],
            'title' => ['required', 'string', 'max:255'],
            'match_type' => ['required', 'in:singles,doubles'],
            'play_datetime' => ['required', 'date', 'after:now'],
            'duration_hours' => ['required', 'numeric', 'min:0.5', 'max:8'],
            'target_level' => ['required', 'in:all,beginner,intermediate,intermediate_plus,advanced'],
            'players_needed' => ['required', 'integer', 'min:2', 'max:20'],
            'total_cost' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $post = DB::transaction(function () use ($data) {
            $totalCost = (int) $data['total_cost'];
            $playersNeeded = (int) $data['players_needed'];
            $data['fee_per_player'] = round($totalCost / $playersNeeded, 2);

            $post = MatchPost::create(array_merge($data, [
                'user_id' => Auth::id(),
                'players_joined' => 1,
                'status' => 'open',
            ]));

            $ownerAmountDue = $this->amountForSeat($totalCost, $playersNeeded, 1);
            $post->participants()->create([
                'user_id' => Auth::id(),
                'status' => 'joined',
                'deposit_status' => $ownerAmountDue > 0 ? 'unpaid' : 'paid',
                'amount_due' => $ownerAmountDue,
            ]);

            return $post;
        });

        return redirect()->route('matchmaking.show', $post)->with('success', 'Đã đăng bài ghép kèo thành công.');
    }

    public function join(MatchPost $matchPost)
    {
        if ($matchPost->user_id === Auth::id()) {
            return back()->with('error', 'Bạn là người tạo bài ghép kèo này.');
        }

        $joined = DB::transaction(function () use ($matchPost) {
            $post = MatchPost::whereKey($matchPost->id)->lockForUpdate()->firstOrFail();

            $joinedCount = $post->participants()->where('status', 'joined')->count();

            if ($post->status !== 'open' || $post->play_datetime->isPast() || $joinedCount >= $post->players_needed) {
                return false;
            }

            if ($post->participants()->where('user_id', Auth::id())->exists()) {
                return false;
            }

            $seatNumber = $joinedCount + 1;
            $amountDue = $this->amountForSeat((int) round((float) $post->total_cost), (int) $post->players_needed, $seatNumber);
            $post->participants()->create([
                'user_id' => Auth::id(),
                'status' => 'joined',
                'deposit_status' => $amountDue > 0 ? 'unpaid' : 'paid',
                'amount_due' => $amountDue,
            ]);
            $post->update([
                'players_joined' => $seatNumber,
                'status' => $seatNumber >= $post->players_needed ? 'full' : 'open',
            ]);

            return true;
        });

        return redirect()->route('matchmaking.show', $matchPost)->with($joined ? 'success' : 'error', $joined
            ? 'Bạn đã tham gia kèo thành công.'
            : 'Kèo này đã đủ người hoặc bạn đã tham gia rồi.');
    }

    public function generateVietQr(MatchPost $matchPost, VietQrProService $vietQr)
    {
        $participant = $matchPost->participants()
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($participant->deposit_status === 'paid') {
            return back()->with('success', 'Khoản chia sẻ của bạn đã được xác nhận thanh toán.');
        }
        if (! in_array($matchPost->status, ['open', 'full'], true) || $matchPost->play_datetime->isPast()) {
            return back()->with('error', 'Kèo này không còn nhận thanh toán.');
        }
        if ($participant->vietqr_url) {
            return back()->with('success', 'Mã VietQR Pro của bạn đã sẵn sàng.');
        }

        try {
            $payment = $vietQr->createPaymentUrl($matchPost, $participant);
            $participant->update([
                'payment_order_id' => $payment['payment_order_id'],
                'vietqr_content' => $payment['vietqr_content'],
                'vietqr_url' => $payment['vietqr_url'],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã tạo mã VietQR Pro cho khoản chia sẻ của bạn.');
    }

    private function amountForSeat(int $totalCost, int $playersNeeded, int $seatNumber): int
    {
        if ($playersNeeded < 1) {
            return 0;
        }

        $baseAmount = intdiv($totalCost, $playersNeeded);
        $remainder = $totalCost % $playersNeeded;

        return $baseAmount + ($seatNumber <= $remainder ? 1 : 0);
    }
}
