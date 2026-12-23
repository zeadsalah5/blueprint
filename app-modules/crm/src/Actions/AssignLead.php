<?php

declare(strict_types=1);

namespace Finishing\Crm\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Models\Lead;
use Illuminate\Support\Facades\DB;

/**
 * Picks the sales agent whose turn it is for a lead's area.
 *
 * Round-robin, computed rather than counted: of the agents who cover the
 * area, the one whose most recent lead is oldest goes next, and an agent who
 * has never been assigned goes before all of them. There is no rotation
 * pointer to drift, and adding or removing an agent re-balances the queue by
 * itself — a stored counter would keep handing leads to someone who left.
 *
 * Returns null, and leaves `assigned_to` null, when nobody covers the area.
 * That is deliberate: a lead from an uncovered area should appear in the
 * panel as nobody's, because "we have no agent for New Capital" is a fact the
 * sales manager needs, and quietly giving it to the first user in the table
 * would hide it.
 *
 * A lead with no area at all — the contact form asks for none — is also left
 * unassigned rather than assigned at random.
 */
final class AssignLead implements Action
{
    /**
     * @return int|null the user id the lead was assigned to
     */
    public function handle(Lead $lead): ?int
    {
        if ($lead->area_id === null) {
            return null;
        }

        $agentId = $this->nextAgentFor($lead->area_id);

        if ($agentId === null) {
            return null;
        }

        $lead->assigned_to = $agentId;
        $lead->save();

        return $agentId;
    }

    /**
     * The covering agent who has waited longest for a lead.
     *
     * The left join is what lets a never-assigned agent win: their aggregate
     * is null, and nulls sort first under `ORDER BY ... ASC` in both MySQL
     * and MariaDB. Portable SQL only (ADR 25) — no window functions.
     */
    public function nextAgentFor(int $areaId): ?int
    {
        /** @var object{user_id: int}|null $row */
        $row = DB::table('area_sales_agent')
            ->join('users', 'users.id', '=', 'area_sales_agent.user_id')
            ->leftJoin('leads', 'leads.assigned_to', '=', 'area_sales_agent.user_id')
            ->where('area_sales_agent.area_id', $areaId)
            ->where('users.is_active', true)
            ->whereNull('users.deleted_at')
            ->groupBy('area_sales_agent.user_id')
            ->select('area_sales_agent.user_id')
            ->selectRaw('max(leads.created_at) as last_assigned_at')
            ->orderByRaw('max(leads.created_at) is null desc')
            ->orderByRaw('max(leads.created_at) asc')
            ->limit(1)
            ->first();

        return $row === null ? null : (int) $row->user_id;
    }
}
