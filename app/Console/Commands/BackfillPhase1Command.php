<?php

namespace App\Console\Commands;

use App\Models\Owner;
use App\Models\Room;
use App\Models\Table;
use App\Services\GeoLocationService;
use App\Services\QRService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class BackfillPhase1Command extends Command
{
    protected $signature = 'vyora:backfill-phase1 {--expand-short-maps : Allow safe Google Maps short-link redirect expansion}';

    protected $description = 'Non-destructively backfill owner slugs, Google Maps coordinates, and qr_codes rows without altering legacy printed QR codes or active sessions.';

    public function handle(): int
    {
        $expand = (bool) $this->option('expand-short-maps');
        $slugCount = 0;
        $coordCount = 0;
        $qrCount = 0;

        $owners = Owner::all();
        foreach ($owners as $owner) {
            $dirty = false;
            if (Schema::hasColumn('owners', 'slug') && empty($owner->slug)) {
                $owner->slug = Owner::generateUniqueSlug($owner->restaurant_name ?: $owner->username, $owner->id);
                $dirty = true;
                $slugCount++;
            }

            if (
                Schema::hasColumn('owners', 'latitude')
                && ($owner->latitude === null || $owner->longitude === null)
                && !empty($owner->google_maps_link)
            ) {
                $coords = GeoLocationService::extractCoordsFromGoogleMapsUrl($owner->google_maps_link, $expand);
                if ($coords) {
                    $owner->latitude = $coords['latitude'];
                    $owner->longitude = $coords['longitude'];
                    $dirty = true;
                    $coordCount++;
                }
            }

            if ($dirty) {
                $owner->timestamps = false;
                $owner->save();
                $owner->timestamps = true;
            }
        }

        if (Schema::hasTable('qr_codes')) {
            foreach (Table::all() as $table) {
                $url = $table->qr_code_data ?: QRService::buildTableUrl($table->owner_id, (int) $table->table_number);
                $existed = \App\Models\QrCode::where('type', 'table')->where('linked_entity_id', $table->id)->exists();
                if (!$existed) {
                    QRService::syncQrCodeRecord($table->owner_id, 'table', $table->id, (string) $table->table_number, $url);
                    $qrCount++;
                }
            }

            foreach (Room::all() as $room) {
                $url = $room->qr_code_data ?: QRService::buildRoomUrl($room->owner_id, (string) $room->room_number);
                $existed = \App\Models\QrCode::where('type', 'room')->where('linked_entity_id', $room->id)->exists();
                if (!$existed) {
                    QRService::syncQrCodeRecord($room->owner_id, 'room', $room->id, (string) $room->room_number, $url);
                    $qrCount++;
                }
            }
        }

        $this->info("Phase 1 backfill complete: {$slugCount} slug(s), {$coordCount} coordinate pair(s), {$qrCount} qr_code row(s) synced. Legacy QR URLs and active sessions untouched.");
        return self::SUCCESS;
    }
}
