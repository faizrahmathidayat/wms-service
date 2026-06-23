<?php

namespace App\Http\Controllers\Off;

use App\Actions\Off\ApproveOffAssessmentAction;
use App\Actions\Off\CreateOffAssessmentAction;
use App\Actions\Off\DeleteEstimasiAction;
use App\Actions\Off\OverrideOffAssessmentAction;
use App\Data\Off\CreateOffAssessmentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Off\CreateOffAssessmentRequest;
use App\Models\OffAssessment;
use App\Models\WorkOrder;
use App\Services\Oms\OmsApiServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Schema(
 *     schema="OffSoResultItem",
 *     type="object",
 *     @OA\Property(property="id",                type="integer", example=1),
 *     @OA\Property(property="assessment_id",     type="integer", example=1),
 *     @OA\Property(property="oms_so_id",         type="string",  example="SO-2026-001",  nullable=true),
 *     @OA\Property(property="is_estimasi",       type="boolean", example=false),
 *     @OA\Property(property="customer_id",       type="integer", example=10,             nullable=true),
 *     @OA\Property(property="stock_ok",          type="boolean", example=true,           nullable=true),
 *     @OA\Property(property="capacity_ok",       type="boolean", example=true,           nullable=true),
 *     @OA\Property(property="manpower_ok",       type="boolean", example=true,           nullable=true),
 *     @OA\Property(property="fleet_ok",          type="boolean", example=true,           nullable=true),
 *     @OA\Property(property="feasibility_status",type="string",  example="LAYAK",        nullable=true, enum={"LAYAK","PARTIAL","TIDAK_LAYAK"}),
 *     @OA\Property(property="final_status",      type="string",  example="OVERRIDDEN",   nullable=true),
 *     @OA\Property(property="override_reason",   type="string",  example="Stok dari gudang lain dikonfirmasi tersedia", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="WorkOrderDetailItem",
 *     type="object",
 *     @OA\Property(property="id",             type="integer", example=1),
 *     @OA\Property(property="work_order_id",  type="integer", example=1),
 *     @OA\Property(property="product_id",     type="integer", example=3),
 *     @OA\Property(property="qty_target",     type="integer", example=1200),
 *     @OA\Property(property="qty_completion", type="integer", example=0),
 *     @OA\Property(property="price",          type="number",  example=2500.00),
 *     @OA\Property(property="amount",         type="number",  example=3000000.00),
 *     @OA\Property(property="total",          type="number",  example=3000000.00),
 *     @OA\Property(property="status",         type="string",  example="DRAFT"),
 *     @OA\Property(property="sequence",       type="integer", example=1)
 * )
 *
 * @OA\Schema(
 *     schema="WorkOrderItem",
 *     type="object",
 *     @OA\Property(property="id",            type="integer", example=1),
 *     @OA\Property(property="assessment_id", type="integer", example=1),
 *     @OA\Property(property="oms_so_id",     type="string",  example="SO-2026-001", nullable=true),
 *     @OA\Property(property="customer_id",   type="integer", example=10,            nullable=true),
 *     @OA\Property(property="status",        type="string",  example="DRAFT",       enum={"DRAFT","ACTIVE","PARTIAL","COMPLETED","CANCELLED"}),
 *     @OA\Property(property="amount",        type="number",  example=3000000.00),
 *     @OA\Property(property="total",         type="number",  example=3150000.00),
 *     @OA\Property(property="off_so_result", ref="#/components/schemas/OffSoResultItem"),
 *     @OA\Property(property="work_order_details", type="array", @OA\Items(ref="#/components/schemas/WorkOrderDetailItem"))
 * )
 *
 * @OA\Schema(
 *     schema="OffAssessmentItem",
 *     type="object",
 *     @OA\Property(property="id",              type="integer", example=1),
 *     @OA\Property(property="warehouse_id",    type="integer", example=1),
 *     @OA\Property(property="assessment_date", type="string",  example="2026-06-24"),
 *     @OA\Property(property="staff_present",   type="integer", example=12),
 *     @OA\Property(property="drivers_present", type="integer", example=4),
 *     @OA\Property(property="status",          type="string",  example="CALCULATED", enum={"DRAFT","CALCULATING","CALCULATED","APPROVED","OVERRIDDEN"}),
 *     @OA\Property(property="created_at",      type="string",  example="2026-06-23T10:00:00+07:00"),
 *     @OA\Property(property="warehouse", type="object",
 *         @OA\Property(property="id",   type="integer", example=1),
 *         @OA\Property(property="code", type="string",  example="CIKOKOL"),
 *         @OA\Property(property="name", type="string",  example="Gudang Cikokol")
 *     )
 * )
 */
class OffAssessmentController extends Controller
{
    /** @var CreateOffAssessmentAction */
    private $createAction;
    /** @var ApproveOffAssessmentAction */
    private $approveAction;
    /** @var DeleteEstimasiAction */
    private $deleteEstimasiAction;
    /** @var OverrideOffAssessmentAction */
    private $overrideAction;
    /** @var OmsApiServiceInterface */
    private $omsApi;

    public function __construct(
        CreateOffAssessmentAction   $createAction,
        ApproveOffAssessmentAction  $approveAction,
        DeleteEstimasiAction        $deleteEstimasiAction,
        OverrideOffAssessmentAction $overrideAction,
        OmsApiServiceInterface      $omsApi
    ) {
        $this->createAction         = $createAction;
        $this->approveAction        = $approveAction;
        $this->deleteEstimasiAction = $deleteEstimasiAction;
        $this->overrideAction       = $overrideAction;
        $this->omsApi               = $omsApi;
    }

    /**
     * @OA\Get(
     *     path="/off/sales-orders",
     *     tags={"OFF — Feasibility"},
     *     summary="Daftar Sales Order dari OMS yang tersedia untuk OFF assessment",
     *     description="Pass-through ke OMS (paginated). Pagination dihandle OMS — WMS hanya forward params dan return response langsung.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="page",          in="query", required=false, description="Halaman (default 1)",                  @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="per_page",      in="query", required=false, description="Jumlah item per halaman (default 15)", @OA\Schema(type="integer", example=15)),
     *     @OA\Parameter(name="start_date",    in="query", required=false, description="Filter tanggal mulai SO (Y-m-d)",      @OA\Schema(type="string", format="date", example="2026-06-01")),
     *     @OA\Parameter(name="end_date",      in="query", required=false, description="Filter tanggal akhir SO (Y-m-d)",      @OA\Schema(type="string", format="date", example="2026-06-30")),
     *     @OA\Parameter(name="search",        in="query", required=false, description="Cari nomor SO atau nama mitra",       @OA\Schema(type="string", example="002224GM")),
     *     @OA\Parameter(name="group_id",      in="query", required=false, description="Filter berdasarkan group mitra",       @OA\Schema(type="integer", example=2)),
     *     @OA\Parameter(name="mitra_type_id", in="query", required=false, description="Filter berdasarkan tipe mitra",        @OA\Schema(type="integer", example=1)),
     *     @OA\Response(
     *         response=200,
     *         description="OK — struktur pagination dari OMS diteruskan langsung",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page",     type="string",  example="15"),
     *                 @OA\Property(property="total",        type="integer", example=1),
     *                 @OA\Property(property="last_page",    type="integer", example=1),
     *                 @OA\Property(property="data", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="sales_order_no",   type="string",  example="002224GM260104025"),
     *                     @OA\Property(property="date",             type="string",  example="2026-01-19 14:50:11"),
     *                     @OA\Property(property="due_date",         type="string",  example="2026-01-19"),
     *                     @OA\Property(property="status",           type="string",  example=""),
     *                     @OA\Property(property="mitra_id",         type="string",  example="002224GM"),
     *                     @OA\Property(property="mitra_name",       type="string",  example="PT SUMBER ALFARIA TRIJAYA - DC BALARAJA"),
     *                     @OA\Property(property="mitra_group",      type="string",  example="PT SUMBER ALFARIA TRIJAYA GROUP"),
     *                     @OA\Property(property="mitra_type",       type="string",  example="MODERN TRADE"),
     *                     @OA\Property(property="warehouse_id",     type="string",  example="00"),
     *                     @OA\Property(property="warehouse_name",   type="string",  example="GUDANG ONLINE"),
     *                     @OA\Property(property="amount",           type="number",  example=240000),
     *                     @OA\Property(property="discount_amount",  type="number",  example=0),
     *                     @OA\Property(property="tax_amount",       type="number",  example=0),
     *                     @OA\Property(property="shipping_cost",    type="number",  example=0),
     *                     @OA\Property(property="total",            type="number",  example=240000),
     *                     @OA\Property(property="is_confirmed",     type="boolean", example=true),
     *                     @OA\Property(property="is_prepare",       type="boolean", example=false),
     *                     @OA\Property(property="is_delivery",      type="boolean", example=false),
     *                     @OA\Property(property="is_completed",     type="boolean", example=false),
     *                     @OA\Property(property="is_cancel",        type="boolean", example=false),
     *                     @OA\Property(property="status_off",       type="string",  example=null, nullable=true),
     *                     @OA\Property(property="source",           type="string",  example="M")
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=502, description="OMS API tidak dapat dihubungi", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function salesOrders(Request $request): JsonResponse
    {
        $filters = $request->only([
            'page',
            'per_page',
            'start_date',
            'end_date',
            'search',
            'group_id',
            'mitra_type_id',
        ]);

        $paginated = $this->omsApi->listSalesOrders($filters);

        // Strip OMS internal URLs — FE navigasi pakai page param sendiri
        return $this->successResponse('OK', [
            'current_page' => $paginated['current_page'] ?? 1,
            'per_page'     => $paginated['per_page']     ?? 15,
            'total'        => $paginated['total']        ?? 0,
            'last_page'    => $paginated['last_page']    ?? 1,
            'data'         => $paginated['data']         ?? [],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/off/assessments",
     *     tags={"OFF — Feasibility"},
     *     summary="Daftar OFF Assessment (paginated)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="data",          type="array", @OA\Items(ref="#/components/schemas/OffAssessmentItem")),
     *             @OA\Property(property="current_page",  type="integer", example=1),
     *             @OA\Property(property="per_page",      type="integer", example=20),
     *             @OA\Property(property="total",         type="integer", example=5)
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(): JsonResponse
    {
        $assessments = OffAssessment::with(['warehouse', 'createdBy'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->simplePaginate(20);

        return $this->successResponse('OK', $assessments);
    }

    /**
     * @OA\Post(
     *     path="/off/assessments",
     *     tags={"OFF — Feasibility"},
     *     summary="Buat OFF Assessment baru",
     *     description="Dua skenario berdasarkan assessment_date:
- **Simpan & Calculating** (`assessment_date` = hari ini): status langsung CALCULATING, job dikirim segera.
- **Simpan & Draft** (`assessment_date` = besok s/d +7 hari): status DRAFT, job dikirim scheduler 07:00 WIB di hari assessment.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"warehouse_id","assessment_date","staff_present","drivers_present"},
     *             @OA\Property(property="warehouse_id",    type="integer", example=1,            description="ID gudang"),
     *             @OA\Property(property="assessment_date", type="string",  example="2026-06-24", description="Tanggal OFF. Hari ini s/d +7 hari."),
     *             @OA\Property(property="staff_present",   type="integer", example=12,           description="Jumlah staff hadir hari itu"),
     *             @OA\Property(property="drivers_present", type="integer", example=4,            description="Jumlah driver hadir"),
     *             @OA\Property(property="so_ids",          type="array",   description="Daftar OMS SO ID yang akan di-assess",
     *                 @OA\Items(type="string", example="SO-2026-001")
     *             ),
     *             @OA\Property(property="estimasi", type="array", description="Baris estimasi (tanpa SO OMS)",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="items", type="array",
     *                         @OA\Items(
     *                             type="object",
     *                             required={"product_id","qty"},
     *                             @OA\Property(property="product_id", type="integer", example=3),
     *                             @OA\Property(property="qty",        type="integer", example=500)
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Assessment berhasil dibuat",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Assessment berhasil dibuat."),
     *             @OA\Property(property="data",    ref="#/components/schemas/OffAssessmentItem")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=502, description="Gagal fetch SO dari OMS", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function store(CreateOffAssessmentRequest $request): JsonResponse
    {
        $data = CreateOffAssessmentData::fromRequest($request);
        $assessment = $this->createAction->execute($data);

        return $this->successResponse('Assessment berhasil dibuat.', $assessment->load(['workOrders.workOrderDetails', 'workOrders.offSoResult']), 201);
    }

    /**
     * @OA\Get(
     *     path="/off/assessments/{assessment}",
     *     tags={"OFF — Feasibility"},
     *     summary="Detail OFF Assessment beserta Work Order dan hasil kalkulasi",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assessment", in="path", required=true, description="ID assessment", @OA\Schema(type="integer", example=1)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 allOf={@OA\Schema(ref="#/components/schemas/OffAssessmentItem")},
     *                 @OA\Property(property="work_orders", type="array", @OA\Items(ref="#/components/schemas/WorkOrderItem"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(OffAssessment $assessment): JsonResponse
    {
        $assessment->load([
            'warehouse',
            'createdBy',
            'workOrders.workOrderDetails.product',
            'workOrders.offSoResult',
            'workOrders.workOrderDetails.workOrderBatchPicks.batch',
        ]);

        return $this->successResponse('OK', $assessment);
    }

    /**
     * @OA\Post(
     *     path="/off/assessments/{assessment}/approve",
     *     tags={"OFF — Feasibility"},
     *     summary="Approve OFF Assessment",
     *     description="Hanya bisa dilakukan saat status = CALCULATED. Work Order dengan feasibility_status = LAYAK diaktifkan (status → ACTIVE). Work Order TIDAK_LAYAK tetap DRAFT.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assessment", in="path", required=true, description="ID assessment", @OA\Schema(type="integer", example=1)),
     *     @OA\Response(
     *         response=200,
     *         description="Assessment berhasil di-approve",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Assessment berhasil di-approve."),
     *             @OA\Property(property="data",    ref="#/components/schemas/OffAssessmentItem")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Status bukan CALCULATED", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Tidak ditemukan",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",          @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function approve(OffAssessment $assessment): JsonResponse
    {
        $assessment = $this->approveAction->execute($assessment);

        return $this->successResponse('Assessment berhasil di-approve.', $assessment);
    }

    /**
     * @OA\Post(
     *     path="/off/assessments/{assessment}/override",
     *     tags={"OFF — Feasibility"},
     *     summary="Override OFF Assessment — force proceed SO yang TIDAK_LAYAK atau PARTIAL",
     *     description="Hanya bisa saat status = CALCULATED. User memilih SO result mana yang di-override beserta alasannya. SO yang dipilih diaktifkan meski tidak memenuhi kelayakan. SO LAYAK tetap diaktifkan normal. Assessment status → OVERRIDDEN.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assessment", in="path", required=true, description="ID assessment", @OA\Schema(type="integer", example=1)),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"off_so_result_ids","reason"},
     *             @OA\Property(property="off_so_result_ids", type="array", description="ID off_so_results yang akan di-override (harus TIDAK_LAYAK atau PARTIAL)",
     *                 @OA\Items(type="integer", example=3)
     *             ),
     *             @OA\Property(property="reason", type="string", maxLength=500, example="Stok dari gudang KARAWACI sudah dikonfirmasi tersedia oleh logistik")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Assessment berhasil di-override",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Assessment berhasil di-override."),
     *             @OA\Property(property="data",    ref="#/components/schemas/OffAssessmentItem")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal atau status bukan CALCULATED", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Tidak ditemukan",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function override(OffAssessment $assessment, Request $request): JsonResponse
    {
        $request->validate([
            'off_so_result_ids'   => ['required', 'array', 'min:1'],
            'off_so_result_ids.*' => ['integer'],
            'reason'              => ['required', 'string', 'max:500'],
        ]);

        $assessment = $this->overrideAction->execute(
            $assessment,
            $request->input('off_so_result_ids'),
            $request->input('reason')
        );

        return $this->successResponse('Assessment berhasil di-override.', $assessment);
    }

    /**
     * @OA\Delete(
     *     path="/off/assessments/{assessment}/estimasi/{workOrder}",
     *     tags={"OFF — Feasibility"},
     *     summary="Hapus baris estimasi dari OFF Assessment",
     *     description="Hanya bisa dilakukan saat status bukan CALCULATING. Jika assessment sudah CALCULATED, kalkulasi diulang otomatis setelah estimasi dihapus. Hanya Work Order yang berasal dari estimasi (bukan SO OMS) yang bisa dihapus.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="assessment", in="path", required=true, description="ID assessment",  @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="workOrder",  in="path", required=true, description="ID work order estimasi", @OA\Schema(type="integer", example=5)),
     *     @OA\Response(
     *         response=200,
     *         description="Estimasi berhasil dihapus",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Estimasi berhasil dihapus.")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Assessment sedang CALCULATING atau WO bukan estimasi", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=404, description="Tidak ditemukan",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function destroyEstimasi(OffAssessment $assessment, WorkOrder $workOrder): JsonResponse
    {
        $this->deleteEstimasiAction->execute($assessment, $workOrder);

        return $this->successResponse('Estimasi berhasil dihapus.');
    }

    /**
     * @OA\Get(
     *     path="/off/group-customers",
     *     tags={"OFF — Feasibility"},
     *     summary="Daftar group customer dari OMS (untuk filter Sales Order)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, description="Cari nama group customer", @OA\Schema(type="string", example="alfaria")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page",     type="integer", example=15),
     *                 @OA\Property(property="total",        type="integer", example=10),
     *                 @OA\Property(property="last_page",    type="integer", example=1),
     *                 @OA\Property(property="data",         type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated",              @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=502, description="OMS API tidak dapat dihubungi", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function groupCustomers(Request $request): JsonResponse
    {
        $filters = $request->only(['search']);

        $paginated = $this->omsApi->listGroupCustomers($filters);

        return $this->successResponse('OK', [
            'current_page' => $paginated['current_page'] ?? 1,
            'per_page'     => $paginated['per_page']     ?? 15,
            'total'        => $paginated['total']        ?? 0,
            'last_page'    => $paginated['last_page']    ?? 1,
            'data'         => $paginated['data']         ?? [],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/off/mitra-types",
     *     tags={"OFF — Feasibility"},
     *     summary="Daftar tipe mitra dari OMS (untuk filter Sales Order)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search", in="query", required=false, description="Cari nama tipe mitra", @OA\Schema(type="string", example="modern")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="per_page",     type="integer", example=15),
     *                 @OA\Property(property="total",        type="integer", example=5),
     *                 @OA\Property(property="last_page",    type="integer", example=1),
     *                 @OA\Property(property="data",         type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated",              @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=502, description="OMS API tidak dapat dihubungi", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function mitraTypes(Request $request): JsonResponse
    {
        $filters = $request->only(['search']);

        $paginated = $this->omsApi->listMitraTypes($filters);

        return $this->successResponse('OK', [
            'current_page' => $paginated['current_page'] ?? 1,
            'per_page'     => $paginated['per_page']     ?? 15,
            'total'        => $paginated['total']        ?? 0,
            'last_page'    => $paginated['last_page']    ?? 1,
            'data'         => $paginated['data']         ?? [],
        ]);
    }

}
