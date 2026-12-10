<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;

class Audit
{
    public static function record(int $userId, string $action, string $entity, int $entityId): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'created_at' => now('UTC'),
        ]);
    }
}
