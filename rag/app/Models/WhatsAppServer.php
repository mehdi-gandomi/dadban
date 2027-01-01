<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A WhatsApp QR core server; can run on this host or any other server. */
class WhatsAppServer extends Model
{
    protected $table = 'whatsapp_servers';

    protected $fillable = ['name', 'url', 'port', 'secret', 'capacity', 'active'];

    protected $casts = ['secret' => 'encrypted', 'active' => 'boolean', 'port' => 'integer', 'capacity' => 'integer'];

    protected $hidden = ['secret'];

    public function baseUrl(): string
    {
        return rtrim($this->url, '/').':'.$this->port;
    }
}
