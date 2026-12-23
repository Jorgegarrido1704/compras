<?php

// app/Mail/OrdenCompraPO.php

namespace App\Mail;

use App\Models\OrdenCompra;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrdenCompraPO extends Mailable
{
    public function __construct(
        public OrdenCompra $orden,
        public string $path,
        public string $nombre,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Orden de compra {$this->orden->folio}");
    }

    public function content(): Content
    {
        $folio = e($this->orden->folio);
        $fecha = e(Carbon::parse($this->orden->fecha_pago_programada)->format('d/m/Y'));

        return new Content(htmlString: "<p>Hola,</p><p>Se adjunta la PO de la orden <strong>{$folio}</strong>.</p>
        <p>Favor de tomar una fotografia como evidencia una vez que llega el producto y mandarla a Dafne Flores.</p>
        <p>Fecha de pago programada: {$fecha}</p>");
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('public', $this->path)
                ->as($this->nombre)
                ->withMime('application/pdf'),
        ];
    }
}
