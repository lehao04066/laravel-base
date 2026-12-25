<?php

namespace App\Mail;

use App\Models\VenueComplaint;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VenueComplaintSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public VenueComplaint $complaint,
        public string $recipientType
    ) {
        $this->complaint->loadMissing(['user', 'venue']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Khiếu nại mới #'.$this->complaint->id.' · '.$this->complaint->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.venue-complaint-submitted',
        );
    }
}
