<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetCode extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public readonly string $code
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "LMS verification code: {$this->code} - " . now()->format('H:i:s')
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: <<<HTML
                <div dir="rtl" style="font-family:Tahoma; text-align:center;">

                    <h2>استعادة كلمة المرور</h2>

                    <p>تلقينا طلباً لإعادة تعيين كلمة مرور حسابك في المكتبة.</p>

                    <h1 dir="ltr" style="color:#2563eb; letter-spacing:6px;">
                        {$this->code}
                    </h1>

                    <p>الرمز صالح لمدة 5 دقائق.</p>

                    <p>لا تشارك هذا الرمز مع أي شخص.</p>

                    <p>إذا لم تطلب تغيير كلمة المرور، تجاهل هذه الرسالة.</p>

                </div>
            HTML
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
