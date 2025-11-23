<?php
// app/Mail/LowStockNotification.php

namespace App\Mail;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LowStockNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $item;

    /**
     * Create a new message instance.
     */
    public function __construct(Item $item)
    {
        $this->item = $item;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Peringatan: Stok Barang Menipis - ' . $this->item->name)
                    ->view('emails.low_stock');
    }
}