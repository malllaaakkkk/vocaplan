<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Planner;

final class JournalController extends Controller
{
    public function update(): void
    {
        $this->requireCsrf();
        $data = $this->input();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['date'] ?? '')) ? (string) $data['date'] : today();
        $planner = Planner::findOrCreate((int) Auth::id(), $date);

        $journal = Planner::upsertJournal((int) Auth::id(), (int) $planner['id'], $data);
        $this->json(['journal' => $journal]);
    }
}
