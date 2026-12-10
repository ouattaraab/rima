<?php
namespace App\Domain\Dashboard\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Referential\Models\Structure;
use App\Domain\User\Models\User;
use App\Domain\Dashboard\Services\DashboardService;
use App\Http\Controllers\Web\IncorporationDashboardController;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Users without dashboard permission are redirected to vehicles list
        if (!$user->hasPermissionTo('dashboard.view')) {
            return redirect()->route('vehicles.index');
        }

        // Retrieve filter parameters
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $structureCodes = $request->input('structures', []);
        if (!is_array($structureCodes)) $structureCodes = [$structureCodes];

        $query = Vehicle::query();

        if ($user->hasRole('supervisor_cidec')) {
            $agentIds = User::role('agent_cidec')->pluck('id');
            $query->whereIn('collected_by', $agentIds);
        }

        // Apply date filters
        if ($dateFrom) {
            $query->whereDate('collected_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('collected_at', '<=', $dateTo);
        }
        // Apply structure filter
        if (!empty($structureCodes)) {
            $query->whereIn('structure_ci', $structureCodes);
        }

        $total = (clone $query)->count();
        $validated = (clone $query)->where('form_status', 'validated')->count();
        $rejected = (clone $query)->where('form_status', 'rejected')->count();
        $synchronized = (clone $query)->where('form_status', 'synchronized')->count();
        $draft = (clone $query)->where('form_status', 'draft')->count();

        $byType = (clone $query)->selectRaw('vehicle_type, count(*) as count')->groupBy('vehicle_type')->pluck('count', 'vehicle_type');
        $byCategory = (clone $query)->where('vehicle_type', 'Auto')->selectRaw('category, count(*) as count')->groupBy('category')->pluck('count', 'category');
        $byStatus = (clone $query)->selectRaw('form_status, count(*) as count')->groupBy('form_status')->pluck('count', 'form_status');

        $recentVehicles = (clone $query)->with('collector')->latest('collected_at')->take(10)->get();

        $topAgents = User::role('agent_cidec')
            ->withCount('vehicles')
            ->orderByDesc('vehicles_count')
            ->take(5)
            ->get();

        // Map data from DashboardService (respects role-based filtering)
        $mapAgentIds = null;
        if ($user->hasRole('supervisor_cidec')) {
            $mapAgentIds = User::role('agent_cidec')->pluck('id')->toArray();
        }
        $mapData = $this->dashboardService->getMapData($dateFrom, $dateTo, null, $mapAgentIds);

        // Structures for the filter dropdown
        $structures = Structure::where('is_active', true)->orderBy('code')->get();

        // F16 - KPIs incorporation (MVP1), injectes dans le dashboard principal.
        $incorporationWidgets = app(IncorporationDashboardController::class)->widgets();

        return view('dashboard', compact(
            'total', 'validated', 'rejected', 'synchronized', 'draft',
            'byType', 'byCategory', 'byStatus',
            'recentVehicles', 'topAgents',
            'mapData', 'structures',
            'incorporationWidgets'
        ));
    }
}
