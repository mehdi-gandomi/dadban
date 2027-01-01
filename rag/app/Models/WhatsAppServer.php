<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A WhatsApp QR core server; can run on this host or any other server. */
class WhatsAppServer extends Model
{
    protected $table = 'whatsapp_servers';

    protected $fillable = ['name', 'url', 'port', 'secret', 'capacity', 'active', 'proxy', 'tunnel_url'];

    protected $casts = ['secret' => 'encrypted', 'proxy' => 'encrypted', 'active' => 'boolean', 'port' => 'integer', 'capacity' => 'integer'];

    protected $hidden = ['secret', 'proxy'];

    public function baseUrl(): string
    {
        return rtrim($this->url, '/').':'.$this->port;
    }
}
