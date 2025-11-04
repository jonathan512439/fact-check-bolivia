<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class VerifySimulatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $verifyUrl;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->verifyUrl = URL::temporarySignedRoute(
            'verification.sim', now()->addMinutes(60), ['id' => $user->getKey()]
        );
    }

    public function envelope()
    {
        return new \Illuminate\Mail\Mailables\Envelope(subject: 'Verifica tu correo – '.config('app.name'));
    }

    public function content()
    {
        return new \Illuminate\Mail\Mailables\Content(
            view: 'mail.verify-sim',
            with: [
                'user' => $this->user,
                'verifyUrl' => $this->verifyUrl,
            ],
        );
    }
}

