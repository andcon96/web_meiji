<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendQxCompIssueRequest;
use App\Http\Requests\SendQxIssueUnplannedRequest;
use App\Http\Resources\GeneralResources;
use App\Models\API\MobileApk;
use App\Models\API\TransactionHistory;
use App\Models\API\WorkOrderQAD;
use App\Models\API\xxinvDet;
use App\Models\API\xxinvDetApproval;
use App\Models\Settings\Item;
use App\Models\Settings\Location;
use App\Models\Settings\User;
use App\Services\QxtendServices;
use App\Services\WSAServices;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class APIController extends Controller
{
    public $successStatus = 200;

    public function login(Request $request)
    {
        $usercheck = User::with('getRole')->where('username', request('username'))->first();

        if ($usercheck) {
            if (Auth::attempt(['username' => request('username'), 'password' => request('password')])) {
                // if ($usercheck->android_acc_user != null || $usercheck->android_acc_user != '') {
                $menuaccess = $usercheck->getRole->role_android_acc;
                // } else {
                //     $menuaccess = [];
                // }

                $objToken = $usercheck->createToken('nApp');
                $strToken = $objToken->accessToken;
                $expiration = $objToken->token->expires_at->toDateString();

                $success['token'] = $strToken;
                $success['expirationDate'] = $expiration;

                return response()->json(
                    [
                        'message' => 'success',
                        'user' => $usercheck,
                        'username' => $usercheck->id,
                        'success' => $success,
                        'menuaccess' => $menuaccess,
                    ],
                    $this->successStatus
                );
            } else {
                $response = ['message' => 'Error'];

                return response($response, 422);
            }
        } else {
            return response()->json(['message' => 'Error', 'error' => 'Unauthorised'], 401);
        }
    }

    public function resetPass(Request $request)
    {
        $username = $request->input('username');
        $password = $request->input('password');
        $confpass = $request->input('confpass');
        $oldpass = $request->input('oldpass');

        $hasher = app('hash');

        $users = DB::table('users')
            ->select('id', 'password')
            ->where('users.username', $username)
            ->first();

        if ($hasher->check($oldpass, $users->password)) {
            if ($password != $confpass) {
                return response()->json(['message' => 'Error', 'error' => 'Confirm & New Doesnt Match'], 401);
            } else {
                DB::table('users')
                    ->where('username', $username)
                    ->update(['password' => Hash::make($password)]);

                return response()->json([
                    'message' => 'Success',
                ], 200);
            }
        } else {
            return response()->json(['message' => 'Error', 'error' => 'Old Pass is wrong'], 401);
        }
    }

    public function getWorkOrderQad(Request $request)
    {
        Log::info($request->getContent());
        // Ambil Data Outbound
        $xml = simplexml_load_string($request->getContent());

        $data = $xml->children('soapenv', true)->Body->children('qdoc', true)->meiji_wo->dsWo_mstr->wo_mstr;

        $dataArray = [];
        $dataDetail = [];

        foreach ($data as $datas) {
            foreach ($datas->wod_det as $detailData) {
                $dataDetail[] = [
                    'wodPart' => (string) $detailData->wodPart,
                    'wodQtyReq' => (string) $detailData->wodQtyReq,
                ];
            }

            $dataArray[] = [
                'operation' => (string) $datas->operation,
                'woDomain' => (string) $datas->woDomain,
                'woNbr' => (string) $datas->woNbr,
                'woLot' => (string) $datas->woLot,
                'woOrdDate' => (string) $datas->woOrdDate,
                'woDueDate' => (string) $datas->woDueDate,
                'woPart' => (string) $datas->woPart,
                'woQtyOrd' => (string) $datas->woQtyOrd,
                'woStatus' => (string) $datas->woStatus,
                'detail' => $dataDetail,
            ];
        }

        $flagKirimData = 1;
        // Check Existing ato ga
        $checkData = WorkOrderQAD::where('wo_nbr', (string) $datas->woNbr)->where('wo_lot', (string) $datas->woLot)->orderBy('id', 'DESC')->first();
        if ($checkData) {
            if ($checkData->wo_status == 'R') {
                $flagKirimData = 0;
            }
        }

        // Save Data ke DB
        $newdata = new WorkOrderQAD();
        $newdata->wo_nbr = (string) $datas->woNbr;
        $newdata->wo_lot = (string) $datas->woLot;
        $newdata->wo_status = (string) $datas->woStatus;
        $newdata->wo_qad_data = json_encode($dataArray);
        $newdata->save();

        // Kirim ke Luar
        if ($flagKirimData == 1) {
        }

        return response($request->getContent(), 200)->header('Content-Type', 'text/xml;charset="utf-8"')->header('Accept', 'text/xml')->header('SOAPAction', '""');
    }

    public function getInvWms(Request $req)
    {
        // dd($req->query('inppart'));

        try {
            /* throw new Exception('test exception'); */

            //            $dat = (new WSAServices)->wsaInvWms($req->query('inppart') ?? '', $req->query('inplot') ?? '');
            //         dd($dat);

            //             $query = DB::table('xxinv_det')
            //     ->join(
            //         'item_master',
            //         'item_master.im_item_part',
            //         '=',
            //         'xxinv_det.xxinv_part'
            //     );

            // if ($req->filled('inppart')) {
            //     $query->where('xxinv_det.xxinv_part', $req->query('inppart'));
            // }

            // if ($req->filled('inplot')) {
            //     $query->where('xxinv_det.xxinv_lot', $req->query('inplot'));
            // }

            // $items = $query->get();

            //  dd($items);

            $dat = (new WSAServices)->wsaInvWms(
                $req->query('inppart') ?? '',
                $req->query('inplot') ?? ''
            );

            // =========================
            // Query database
            // =========================
            $query = DB::table('xxinv_det')
                ->join(
                    'item_master',
                    'item_master.im_item_part',
                    '=',
                    'xxinv_det.xxinv_part'
                );

            if ($req->filled('inppart')) {
                $query->where(
                    'xxinv_det.xxinv_part',
                    'like',
                    '%' . $req->query('inppart') . '%'
                    // $req->query('inppart')
                );
            }

            if ($req->filled('inplot')) {
                $query->where(
                    'xxinv_det.xxinv_lot',
                    'like',
                    '%' . $req->query('inplot') . '%'
                    // $req->query('inplot')
                );
            }
            if ($req->filled('inpwh')) {
                $query->where(
                    'xxinv_det.xxinv_wrh',
                    'like',
                    '%' . $req->query('inpwh') . '%'
                    // $req->query('inpwh')
                );
            }

            if ($req->filled('inplevel')) {
                $query->where(
                    'xxinv_det.xxinv_level',
                    'like',
                    '%' . $req->query('inplevel') . '%'
                    // $req->query('inplevel')
                );
            }
            if ($req->filled('inpbin')) {
                $query->where(
                    'xxinv_det.xxinv_bin',
                    'like',
                    '%' . $req->query('inpbin') . '%'
                    // $req->query('inpbin')
                );
            }
            $query->where('xxinv_qtyoh', '>', 0);

            $items = $query->get();



            // =========================
            // Data dari WSA
            // =========================
            // $dat[0] = "true"
            // $dat[1] = array data inventory WMS

            $wmsItems = collect($dat[1] ?? []);

            // =========================
            // JOIN DB dengan WSA
            // =========================
            $result = $items->map(function ($item) use ($wmsItems) {

                $wms = $wmsItems->first(function ($wmsItem) use ($item) {

                    return $wmsItem['t_item'] == $item->xxinv_part
                        && $wmsItem['t_lot'] == $item->xxinv_lot;
                });
                $loc = $item->xxinv_loc;
                // if (! in_array(strtolower($item->xxinv_loc), ['qc-qrt', 'wh-qrt', 'wip'])) {
                //     $loc = 'Pass';
                // } else {
                //     $loc = $item->xxinv_loc;
                // }
                
                if (str_starts_with(strtolower($item->xxinv_loc), 'bl')) {
                    $loc = 'Pass';  
                } else {
                    $loc = $item->xxinv_loc;
                }

                return [
                    // Data dari xxinv_det
                    'xxinv_part' => $item->xxinv_part,
                    'xxinv_loc' => $loc,
                    'xxinv_lot' => $item->xxinv_lot,
                    'xxinv_bin' => $item->xxinv_bin,
                    'xxinv_level' => $item->xxinv_level,
                    'xxinv_site' => $item->xxinv_site,
                    'xxinv_wrh' => $item->xxinv_wrh,
                    'xxinv_qtyoh' => $item->xxinv_qtyoh,
                    'im_item_part' => $item->im_item_part,
                    'im_item_desc' => $item->im_item_desc,
                    'im_item_um' => $item->im_item_um,
                    'xxinv_qty_pick' => $item->xxinv_qty_pick,
                    'xxinv_ref' => $item->xxinv_ref,
                    'xxinv_rel_date' => $item->xxinv_rel_date,
                    'xxinv_exp_date' => $item->xxinv_exp_date,
                    'xxinv_qty_wrh' => $item->xxinv_qty_wrh,
                    'xxinv_qty_smp' => $item->xxinv_qty_smp,
                    'xxinv_qty_shp' => $item->xxinv_qty_shp,
                    'xxinv_qty_wip' => $item->xxinv_qty_wip,

                    // Data dari WSA
                    't_domain' => $wms['t_domain'] ?? null,
                    't_item' => $wms['t_item'] ?? null,
                    't_site' => $wms['t_site'] ?? null,
                    't_loc' => $wms['t_loc'] ?? null,
                    't_lot' => $wms['t_lot'] ?? null,
                    't_exp_fuc' => $wms['t_exp_fuc'] ?? null,
                    't_status' => $wms['t_status'] ?? null,
                ];
            });

            return response()->json([
                'status' => true,
                'Items' => $result,
            ]);
            // if ($items == false) { //jika error koneksi wsa
            //     return response()->json([
            //         'Status' => 'Error',
            //         'Message' => "WSA Error Connection"
            //     ], 500);
            // }

            // if ($items[0] == "false") { //jika data tidak ada
            //     return response()->json([
            //         'Status' => 'Not found',
            //         'Message' => "Data not found"
            //     ], 404); //not found
            // }

            // return response()->json([
            //     // 'Status' => 'Not found',
            //     // 'Message' => "Get inventory WMS successfully",
            //     'Items' => $items
            // ], 200);
        } catch (\Exception $e) {
            dd($e);
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Internal server error',
            ], 500);
        }
    }

    public function checkPallet(Request $req)
    {
        /* dd($request->lotpallet); */

        try {
            /* throw new Exception('test internal server error'); */

            $checkpallet = (new WSAServices())->wsaLotSerialLdDetail($req->lotpallet);
            /*  dd($checkpallet[0]); */

            if ($checkpallet == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Error Connection',
                ], 500);
            }

            if ($checkpallet[0] == 'true') { //jika lot ada

                $result = [];

                foreach ($checkpallet[1] as $item) {
                    $result[] = [
                        't_domain' => (string) $item->t_domain,
                        't_part' => (string) $item->t_part,
                        't_partdesc' => (string) $item->t_partdesc,  // Otomatis jadi "" kalau kosong
                        't_site' => (string) $item->t_site,
                        't_loc' => (string) $item->t_loc,
                        't_lot' => (string) $item->t_lot,
                        't_ref' => (string) $item->t_ref,  // Otomatis jadi "" kalau kosong
                        't_qtyoh' => (string) $item->t_qtyoh,
                        't_balancetotalstok' => (float) $item->t_balancetotalstok,
                        't_supplier' => (string) $item->t_supplier,  // Otomatis jadi "" kalau kosong
                    ];
                }

                return response()->json([
                    'Status' => 'success',
                    'Available' => true,
                    'Data' => $result,
                ], 200);
            } else { //jika lot tidak ada
                return response()->json([
                    'Status' => 'success',
                    'Available' => false,
                    'Data' => '',
                ], 200);
            }
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Internal server error',
            ], 500);
        }
    }

    public function checkLoc(Request $req)
    {
        /* dd($req->location); */
        try {
            /* throw new Exception('test internal server error'); */

            $isLocExist = (new WSAServices)->wsaCheckLocation($req->location);

            /* dd($isLocExist); */

            if ($isLocExist == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Error Connection',
                ], 500);
            }

            if ($isLocExist[0] == 'false') { //jika error response wsa
                return response()->json([
                    'Status' => 'Not found',
                    'Message' => "Location doesn't exist!",
                ], 404); //not found
            }

            return response()->json([
                'Status' => 'success',
                'Message' => 'Location exist',
            ], 200);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Internal server error',
            ], 500);
        }
    }

    public function checkItem(Request $req)
    {
        /* dd($req->item); */
        try {
            /* throw new Exception('test internal server error'); */

            $isItemExist = (new WSAServices)->wsaCheckItem($req->item);

            /* dd($isItemExist); */

            if ($isItemExist == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Item Error Connection',
                ], 500);
            }

            if ($isItemExist[0] == 'false') { //jika error response wsa
                return response()->json([
                    'Status' => 'Not found',
                    'Message' => "Item doesn't exist!",
                ], 404); //not found
            }

            return response()->json([
                'Status' => 'success',
                'Message' => 'Item exist',
                'Item' => $isItemExist[1][0],
            ], 200);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Item Internal server error',
            ], 500);
        }
    }

    public function checkSupplier(Request $req)
    {
        /* dd($req->supplier); */
        try {
            /*  throw new Exception('test internal server error'); */

            $isSupplierExist = (new WSAServices)->wsaCheckSupplier($req->supplier);

            /* dd($isSupplierExist); */

            if ($isSupplierExist == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Supplier Error Connection',
                ], 500);
            }

            if ($isSupplierExist[0] == 'false') { //jika error response wsa
                return response()->json([
                    'Status' => 'Not found',
                    'Message' => "Supplier doesn't exist!",
                ], 404); //not found
            }

            return response()->json([
                'Status' => 'success',
                'Message' => 'Supplier exist',
            ], 200);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Supplier Internal server error',
            ], 500);
        }
    }

    public function getDataInquiry(Request $req)
    {
        /* dd($req->all()); */
        try {
            /* throw new Exception('test internal server error'); */

            $getdatainquiry = (new WSAServices())->wsaDataInquiry($req->item, $req->location);

            if ($getdatainquiry == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Error Connection',
                ], 500);
            }

            if ($getdatainquiry[0] == 'true') { //jika lot ada

                $part = $getdatainquiry[1];
                $partdesc = $getdatainquiry[2];
                $totalstok = $getdatainquiry[3];

                // Master: t_part dan t_balancetotalstok
                $master = [
                    't_part' => $part,
                    't_partdesc' => $partdesc,
                    't_balancetotalstok' => $totalstok,
                ];

                // Detail: loop semua item, ambil field selain master
                $detail = [];
                foreach ($getdatainquiry[4] as $item) {
                    $detail[] = [
                        't_domain' => (string) $item->t_domain,
                        't_partdesc' => (string) $item->t_partdesc,
                        't_site' => (string) $item->t_site,
                        't_loc' => (string) $item->t_loc,
                        't_lot' => (string) $item->t_lot,
                        't_ref' => (string) $item->t_ref,
                        't_qtyoh' => (string) $item->t_qtyoh,
                        't_supplier' => (string) $item->t_supplier,
                        't_createdate' => (string) $item->t_create_date,
                        't_createtime' => sprintf(
                            '%02d:%02d',
                            floor($item->t_create_time / 3600),
                            floor(($item->t_create_time % 3600) / 60)
                        ),
                    ];
                }

                // Gabungkan jadi 1 array
                $result = [
                    'master' => $master,
                    'detail' => $detail,
                ];

                return response()->json([
                    'Status' => 'success',
                    'Available' => true,
                    'Data' => $result,
                ], 200);
            } else { //jika lot tidak ada
                return response()->json([
                    'Status' => 'success',
                    'Available' => false,
                    'Data' => '',
                ], 200);
            }
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Internal server error',
            ], 500);
        }
    }

    public function checkPalletLoc(Request $req)
    {

        try {
            /* throw new Exception('test internal server error'); */

            $checkpallet = (new WSAServices())->wsaLotLoc($req->lotpallet, $req->location);
            /*  dd($checkpallet[0]); */

            if ($checkpallet == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Error Connection',
                ], 500);
            }

            if ($checkpallet[0] == 'true') { //jika lot ada

                $result = [];

                foreach ($checkpallet[1] as $item) {
                    $result[] = [
                        't_domain' => (string) $item->t_domain,
                        't_part' => (string) $item->t_part,
                        't_partdesc' => (string) $item->t_partdesc,  // Otomatis jadi "" kalau kosong
                        't_site' => (string) $item->t_site,
                        't_loc' => (string) $item->t_loc,
                        't_lot' => (string) $item->t_lot,
                        't_ref' => (string) $item->t_ref,  // Otomatis jadi "" kalau kosong
                        't_qtyoh' => (string) $item->t_qtyoh,
                        't_balancetotalstok' => (float) $item->t_balancetotalstok,
                        't_supplier' => (string) $item->t_supplier,  // Otomatis jadi "" kalau kosong
                    ];
                }

                return response()->json([
                    'Status' => 'success',
                    'Available' => true,
                    'Data' => $result,
                ], 200);
            } else { //jika lot tidak ada
                return response()->json([
                    'Status' => 'success',
                    'Available' => false,
                    'Data' => '',
                ], 200);
            }
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Internal server error',
            ], 500);
        }
    }

    public function getLocData(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaGetLocData(
            $req->query('inppart') ?? '',
            $req->query('inplot') ?? '',
            $req->query('inpsite') ?? ''
        );

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found.',
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }
    }

    public function getSites(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaGetSites(
            $req->query('inppart') ?? '',
            $req->query('inplot') ?? ''
        );

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found.',
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }
    }

    public function getWrhData(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaGetWrhData(
            $req->query('inppart') ?? '',
            $req->query('inplot') ?? '',
            $req->query('inpsite') ?? '',
            $req->query('inploc') ?? ''
        );

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found.',
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }
    }

    public function getLevelData(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaGetLevelData(
            $req->query('inppart') ?? '',
            $req->query('inplot') ?? '',
            $req->query('inpsite') ?? '',
            $req->query('inploc') ?? '',
            $req->query('inpwrh') ?? '',
        );

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found.',
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }
    }

    public function getBinData(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaGetBinData(
            $req->query('inppart') ?? '',
            $req->query('inplot') ?? '',
            $req->query('inpsite') ?? '',
            $req->query('inploc') ?? '',
            $req->query('inpwrh') ?? '',
            $req->query('inplevel') ?? ''
        );

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found.',
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }
    }

    public function getHistoryData(Request $req)
    {
        $number = $req->query('trnbr') ?? '';
        $part = $req->query('part') ?? '';
        $program = $req->query('program') ?? '';
        $lot = $req->query('lot') ?? '';
        $page = $req->query('page') ?? 1;
        $perPage = $req->query('per_page') ?? 20; // let frontend control this
        $data = TransactionHistory::query();
        if (! empty($number)) {
            $data->where('tr_order', 'LIKE', '%' . $number . '%');
        }
        if (! empty($part)) {
            $data->where('tr_part', 'LIKE', '%' . $part . '%');
        }
        if (! empty($program)) {
            $data->where('tr_program', 'LIKE', '%' . $program . '%');
        }
        if (! empty($lot)) {
            $data->where('tr_lot', 'LIKE', '%' . $lot . '%');
        }

        // $data = $data->orderBy('id', 'DESC')->get();
        $data = $data->orderBy('id', 'DESC')->paginate($perPage, ['*'], 'page', $page);
        // dd($data); // Remove this when done debugging

        return GeneralResources::collection($data);
    }

    public function cekItemLot(Request $req)
    {
        /* dd($req->loc); */

        $hasil = (new WSAServices())->wsaCekItemLot($req->query('inppart') ?? '', $req->query('inplot') ?? '');

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => $hasil[1], //Data Not Found
            ], 422);
        } else {
            // $listData = $hasil[1];

            return response()->json([
                'Status' => 'Success',
                'Message' => $hasil[1], //Data Found
                'DataWSA' => $hasil[0],
            ], 200);
        }
    }

    public function cekItemLotWeb(Request $req)
    {
        $part = $req->query('inppart') ?? '';
        $lot = $req->query('inplot') ?? '';

        // Validasi data di tabel xxinvDet
        $invDet = xxinvDet::where('xxinv_part', $part)
            ->where('xxinv_lot', $lot)
            ->first();

        if (! $invDet) {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Not Found',
            ], 422);
        }

        return response()->json([
            'Status' => 'Success',
            'Message' => 'Data Found',
            'Data' => $invDet,
        ], 200);
    }

    public function cekStorageLocation(Request $req)
    {
        $part = $req->query('part') ?? '';
        $lot = $req->query('lot') ?? '';
        $site = $req->query('site') ?? '';
        $location = $req->query('location') ?? '';
        $warehouse = $req->query('warehouse') ?? '';
        $level = $req->query('level') ?? '';
        $bin = $req->query('bin') ?? '';

        // Pengecekan ketersediaan kombinasi lokasi pada tabel xxinvDet
        $invDet = xxinvDet::where('xxinv_part', $part)
            ->when($lot, function ($q) use ($lot) {
                return $q->where('xxinv_lot', $lot);
            })
            ->when($site, function ($q) use ($site) {
                return $q->where('xxinv_site', $site);
            })
            ->when($location, function ($q) use ($location) {
                return $q->where('xxinv_loc', $location);
            })
            ->where('xxinv_wrh', $warehouse)
            ->where('xxinv_level', $level)
            ->where('xxinv_bin', $bin)
            ->first();

        if (! $invDet) {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Warehouse / Level / Bin tidak sesuai atau Item tidak tersedia di lokasi tersebut.',
            ], 422);
        }

        return response()->json([
            'Status' => 'Success',
            'Message' => 'Lokasi Penyimpanan Valid',
            'Data' => $invDet,
        ], 200);
    }

    public function getSiteLocationLookup(Request $req)
    {
        $part = $req->query('part') ?? '';
        $lot = $req->query('lot') ?? '';

        // Mengambil data site & location berdasarkan part & lot dari xxinvDet
        $invData = xxinvDet::select(
            'xxinv_site as site',
            'xxinv_loc as location',
            'xxinv_wrh as warehouse',
            'xxinv_level as level',
            'xxinv_bin as bin'
        )
            ->where('xxinv_part', $part)
            ->when($lot, function ($q) use ($lot) {
                return $q->where('xxinv_lot', $lot);
            })
            ->get();

        if ($invData->isEmpty()) {
            return response()->json([
                'Status' => 'Error',
                'Message' => 'Data Site/Location tidak ditemukan untuk item tersebut.',
            ], 404);
        }

        return response()->json([
            'Status' => 'Success',
            'Message' => 'Data Found',
            'Data' => $invData,
        ], 200);
    }

    // Lookup Daftar Site berdasarkan Part & Lot
    public function getSiteLookup(Request $req)
    {
        $part = $req->query('part') ?? '';
        $lot = $req->query('lot') ?? '';

        $sites = xxinvDet::select('xxinv_site as site')
            ->where('xxinv_part', $part)
            ->when($lot, function ($q) use ($lot) {
                return $q->where('xxinv_lot', $lot);
            })
            ->groupBy('xxinv_site')
            ->get();

        return response()->json([
            'Status' => 'Success',
            'Data' => $sites,
        ], 200);
    }

    // Lookup Daftar Location berdasarkan Part, Lot, & Site
    public function getLocationLookup(Request $req)
    {
        $part = $req->query('part') ?? '';
        $lot = $req->query('lot') ?? '';
        $site = $req->query('site') ?? '';

        $locations = xxinvDet::select('xxinv_loc as location')
            ->where('xxinv_part', $part)
            ->when($lot, function ($q) use ($lot) {
                return $q->where('xxinv_lot', $lot);
            })
            ->where('xxinv_site', $site)
            ->groupBy('xxinv_loc')
            ->get();

        return response()->json([
            'Status' => 'Success',
            'Data' => $locations,
        ], 200);
    }

    public function sendQxCompIssue(SendQxCompIssueRequest $request)
    {
        Log::info($request->all());

        $wonbr = $request->wonbr;
        $location = $request->location;
        $lot = $request->lot;
        $effdate = $request->effdate;
        $part = $request->part;
        $qty = $request->qty;
        $site = $request->site;
        $lotserial = $request->lotserial;
        // $wonbr    = $data['wonbr'] ?? null;
        // $location = $data['location'] ?? null;
        // $lot      = $data['lot'] ?? null;
        // $effdate  = $data['effdate'] ?? null;
        // $part     = isset($data['part']) &&  $data['part'] !== '' ? explode(';', $data['part']) : [];
        // $qty      = isset($data['qty']) && $data['qty'] !== '' ? explode(';', $data['qty']) : [];
        // $site     = isset($data['site']) && $data['site'] !== '' ? explode(';', $data['site']) : [];
        // $lotserial = isset($data['lotserial']) && $data['lotserial'] !== '' ? explode(';', $data['lotserial']) : [];

        $sendQxCompIssue = (new QxtendServices())->qxWorkOrderComponentIssueDKP($wonbr, $lot, $effdate, $part, $qty, $site, $location, $lotserial);

        if ($sendQxCompIssue[0] == 'true') {
            return response()->json([
                'Status' => 'Success',
                'Message' => $sendQxCompIssue[1],
            ], 200);
        } else {
            return response()->json([
                'Status' => 'Error',
                'Message' => $sendQxCompIssue[1],
            ], 422);
        }
    }

    public function getAPKLatestVersion()
    {
        $data = MobileApk::where('apk_is_active', 1)
            ->orderByDesc('apk_updated_number')
            ->first();

        return response()->json($data);
    }

    public function getUm(Request $request)
    {
        $data = Item::where('im_item_part', $request->item)

            ->first();

        return response()->json([
            'Status' => 'Success',
            'Data' => $data->im_item_um,
        ], 200);
    }


    public function getItem(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        // Ambil parameter 'search' yang dikirim dari Flutter
        $search  = $request->input('search');

        $query = Item::query();

        // Jalankan filter jika keyword search tidak kosong
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('im_item_part', 'LIKE', "%{$search}%")
                    ->orWhere('im_item_desc', 'LIKE', "%{$search}%");
            });
        }

        // Jalankan pagination setelah query dibentuk
        $data = $query->paginate($perPage);

        return response()->json([
            'Status' => 'Success',
            'Data'   => $data->items(),
            'Meta'   => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
                'has_more'     => $data->hasMorePages(),
            ]
        ], 200);
    }

    public function getLocation()
    {
        $data = Location::get();

        return response()->json([
            'Status' => 'Success',
            'Data' => $data,
        ], 200);
    }

    public function getLotWsa(Request $request)
    {

        try {

            $isLotExist = (new WSAServices)->wsaGetLot($request->item);
            log::info($isLotExist);
            // dd($isLotExist);

            if ($isLotExist == false) { //jika error koneksi wsa
                return response()->json([
                    'Status' => 'Error',
                    'Message' => 'WSA Item Error Connection',
                ], 500);
            }

            if ($isLotExist[0] == 'false') { //jika error response wsa
                return response()->json([
                    'Status' => 'Not found',
                    'Message' => "Item doesn't exist!",
                ], 404); //not found
            }

            return response()->json([
                'Status' => 'success',
                'Message' => 'lot exist',
                'Item' => $isLotExist,
            ], 200);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json([
                'Status' => 'Error',
                'Message' => 'Item Internal server error',
            ], 500);
        }
    }

    public function getWhLevelBin(Request $request)
    {
        $xxinvDet = xxinvDet::select('xxinv_wrh', 'xxinv_level', 'xxinv_bin')
            ->where('xxinv_site', $request->site)
            ->where('xxinv_wrh', $request->wrh)
            ->where('xxinv_part', $request->part)
            ->where('xxinv_qtyoh', '==', 0)
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'warehouse level and bin data found',
            'data' => $xxinvDet,
        ], 200);
    }

    public function outboundxxinvDet(Request $req)
    {
        // Log::channel('customlog')->info('masuk');

        DB::beginTransaction();
        try {
            $rawContent = $req->getContent();
            $xml = simplexml_load_string($rawContent);

            // $xml = simplexml_load_string($req->getContent());
            log::info($xml);
            if ($xml === false) {
                log::info('error');
                throw new \Exception('Malformed XML payload');
            } else {
                log::info('cont');
            }

            $body = $xml->children('soapenv', true)->Body;
            $xxlddetwms = $body->children('qdoc', true)->WmsLdDet;
            $dsLdDet = $xxlddetwms->children('qdoc', true)->dsLd_det;
            $ldDet = $dsLdDet->children('qdoc', true)->ld_det;
            $fields = $ldDet->children('qdoc', true);
            // log::info($fields);

            $data = [
                'operation' => (string) $fields->operation,
                'ldDomain' => (string) $fields->ldDomain,
                'ldLoc' => (string) $fields->ldLoc,
                'ldLot' => (string) $fields->ldLot,
                'ldPart' => (string) $fields->ldPart,
                'ldRef' => (string) $fields->ldRef,
                'ldSite' => (string) $fields->ldSite,
            ];

            // Log::info(json_encode($data['ldDomain']));

            $xxinvDet = xxinvDet::where('xxinv_domain', $data['ldDomain'])
                ->where('xxinv_site', $data['ldSite'])
                ->where('xxinv_lot', $data['ldLot'])
                ->where('xxinv_part', $data['ldPart'])
                ->where('xxinv_loc', '!=', 'WIP')
                ->get();
            // $xxinvDet2 = xxinvDet::where('xxinv_domain', $data['ldDomain'])
            //     ->where('xxinv_site', $data['ldSite'])
            //     ->where('xxinv_lot', $data['ldLot'])
            //     ->where('xxinv_part', $data['ldPart'])
            //     ->toSql();
            // Log::channel('customlog')->info($xxinvDet2. ' '.$data['ldDomain']. ' '.$data['ldSite']. ' '.$data['ldLot']. ' '.$data['ldPart']);
            foreach ($xxinvDet as $det) {
                if ($data['ldRef'] != $det->xxinv_ref) {
                    $det->xxinv_ref = $data['ldRef'];
                }
                $det->xxinv_qtyoh =  $det->xxinv_qtyoh - $det->xxinv_qty_smp;
                $det->xxinv_qty_smp = 0;
                $det->xxinv_loc = $data['ldLoc'];
                $det->save();
            }

            // $xxinvDetApproval = xxinvDetApproval::where('xxinv_domain', $data['ldDomain'])
            //     ->where('xxinv_siteto', $data['ldSite'])
            //     ->where('xxinv_lot', $data['ldLot'])
            //     ->where('xxinv_part', $data['ldPart'])
            //     ->get();
            // foreach ($xxinvDetApproval as $detapproval) {
            //     $detapproval->xxinv_loc = $data['ldLoc'];
            //     $detapproval->save();
            // }
            DB::commit();

            Log::channel('customlog')->info(json_encode($data));

            return response($this->soapAck(), 200)
                ->header('Content-Type', 'text/xml; charset=utf-8');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::info('outboundxxinvDet error: ' . $e->getMessage());

            return response($this->soapAck(false, $e->getMessage()), 500)
                ->header('Content-Type', 'text/xml; charset=utf-8');
        }
    }

    private function soapAck(bool $success = true, string $message = 'Success')
    {
        $status = $success ? 'SUCCESS' : 'ERROR';
        $escaped = htmlspecialchars($message);

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
            <soapenv:Body>
                <status>{$status}</status>
                <message>{$escaped}</message>
            </soapenv:Body>
        </soapenv:Envelope>
        XML;
    }

    public function getWipItem()
    {
        // Log::info($request->all());

        // $wonbr = $request->wonbr;
        // $location = $request->location;
        // $lot = $request->lot;
        // $effdate = $request->effdate;
        // $part = $request->part;
        // $qty = $request->qty;
        // $site = $request->site;
        // $lotserial = $request->lotserial;
        // $wonbr    = $data['wonbr'] ?? null;
        // $location = $data['location'] ?? null;
        // $lot      = $data['lot'] ?? null;
        // $effdate  = $data['effdate'] ?? null;
        // $part     = isset($data['part']) &&  $data['part'] !== '' ? explode(';', $data['part']) : [];
        // $qty      = isset($data['qty']) && $data['qty'] !== '' ? explode(';', $data['qty']) : [];
        // $site     = isset($data['site']) && $data['site'] !== '' ? explode(';', $data['site']) : [];
        // $lotserial = isset($data['lotserial']) && $data['lotserial'] !== '' ? explode(';', $data['lotserial']) : [];
        // $xxinvdet = xxinvDet::from('xxinvdet as n')
        // ->leftjoin()
        // ->where('xxinv_loc', 'WIP')->orderBy('xxinv_part')

        // ->select(
        //     'xxinv_part as part', 
        //     'xxinv_lot as lot', 
        //     'xxinv_site as site', 
        //     'xxinv_loc as location',
        //     'xxinv_wrh as warehouse', 
        //     'xxinv_level as level', 
        //     'xxinv_bin as bin', 
        //     'xxinv_qty_wrh as qty_wrh')->get();

        $xxinvdet = xxinvDet::from('xxinv_det as w')
            ->leftJoin('xxinv_det as n', function ($join) {
                $join->on('w.xxinv_part',  '=', 'n.xxinv_part')
                    ->on('w.xxinv_lot',   '=', 'n.xxinv_lot')
                    ->on('w.xxinv_site',  '=', 'n.xxinv_site')
                    ->on('w.xxinv_wrh',   '=', 'n.xxinv_wrh')
                    ->on('w.xxinv_level', '=', 'n.xxinv_level')
                    ->on('w.xxinv_bin',   '=', 'n.xxinv_bin')
                    ->where('n.xxinv_loc', '!=', 'WIP');
            })
            ->where('w.xxinv_loc', 'WIP')
            ->orderBy('w.xxinv_part')
            ->select(
                'w.xxinv_part as part',
                'w.xxinv_lot as lot',
                'w.xxinv_site as site',
                'w.xxinv_loc as loc',
                'w.xxinv_wrh as warehouse',
                'w.xxinv_level as level',
                'w.xxinv_bin as bin',
                'w.xxinv_qty_wrh as qty_wrh',
                'n.xxinv_loc as oriloc'
            )
            ->get();
        $xxinvdet = $xxinvdet->map(function ($row) {
            $row->oriloc = $row->oriloc ?? '';
            return $row;
        });
        return response()->json($xxinvdet);
    }

    public function apiIssueUnplanned(SendQxIssueUnplannedRequest $request)
    {
        try {

            DB::beginTransaction();


            $part = $request->part;
            $site = $request->site;
            $location = $request->location;
            $lotserial = $request->lotserial;
            $qty = $request->qty;
            $warehouse = $request->warehouse;
            $level = $request->level;
            $bin = $request->bin;
            $oriloc = $request->oriloc;

            $qty = floatval(str_replace(',', '', $request->qty));

            $xxinvdet = xxinvDet::where('xxinv_part', $part)
                ->where('xxinv_lot', $lotserial)
                ->where('xxinv_loc', '=', $oriloc)
                ->where('xxinv_site', $site)
                ->where('xxinv_wrh', $warehouse)
                ->where('xxinv_level', $level)
                ->where('xxinv_bin', $bin)
                ->first();

            if (!$xxinvdet) {
                return response()->json(
                    [
                        'Status' => 'Error',
                        'Message' => 'Please contact admin',
                    ],
                    422,
                );
            }
            $qxtendServices = new QxtendServices();

            $qxtend = $qxtendServices->qxIssueUnplannedApi($request, $xxinvdet);

            if ($qxtend[0] == false) {
                DB::rollback();

                Log::channel('confirmOtherTransaction')->info($qxtend[1]);

                return response()->json(
                    [
                        'Status' => 'Unprocessable',
                        'Message' => $qxtend[1],
                    ],
                    422,
                );
            }



            // $part = $request->part;
            // $site = $req->site;
            // $location = $req->location;
            // $lotserial = $req->lotserial;
            // $warehouse = $req->warehouse;
            // $level = $req->level;
            // $bin = $req->bin;

            $existingInv = xxinvDet::where('xxinv_part', $part)
                ->where('xxinv_site', $site)
                ->where('xxinv_loc', $location)
                ->where('xxinv_lot', $lotserial)
                ->when($warehouse, function ($q) use ($warehouse) {
                    return $q->where('xxinv_wrh', $warehouse);
                })
                ->when($level, function ($q) use ($level) {
                    return $q->where('xxinv_level', $level);
                })
                ->when($bin, function ($q) use ($bin) {
                    return $q->where('xxinv_bin', $bin);
                })
                ->first();

            if ($existingInv) {

                $existingInv->xxinv_qtyoh = $existingInv->xxinv_qtyoh - $qty;
                $existingInv->xxinv_qty_wrh = $existingInv->xxinv_qty_wrh - $qty;
                $existingInv->save();
            } else {

                $newInv = new xxinvDet();
                $newInv->xxinv_domain = 'MIPI';
                $newInv->xxinv_part = $part;
                $newInv->xxinv_site = $site;
                $newInv->xxinv_loc = $location;
                $newInv->xxinv_lot = $lotserial;
                $newInv->xxinv_wrh = $warehouse;
                $newInv->xxinv_level = $level;
                $newInv->xxinv_bin = $bin;
                $newInv->xxinv_qtyoh = $qty;
                $newInv->xxinv_ref = '';
                $newInv->xxinv_exp_date = '';
                $newInv->save();
            }



            $newTransactionHistory = new TransactionHistory();
            $newTransactionHistory->tr_nbr = '';
            $newTransactionHistory->tr_order = '';
            $newTransactionHistory->tr_program = 'Issues Unplanned Module';
            $newTransactionHistory->tr_activity = 'Submit Issues API';
            $newTransactionHistory->tr_user = 'DKP';
            $newTransactionHistory->tr_part = $part ?? '';
            $newTransactionHistory->tr_uom = '';
            $newTransactionHistory->tr_line = '';
            $newTransactionHistory->tr_lot = $lotserial ?? '';
            $newTransactionHistory->tr_qty = $qty;
            $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
            $newTransactionHistory->tr_reference = '';
            $newTransactionHistory->tr_site = $site ?? '';
            $newTransactionHistory->tr_location = $location ?? '';
            $newTransactionHistory->tr_warehouse = $warehouse ?? '';
            $newTransactionHistory->tr_level = $level ?? '';
            $newTransactionHistory->tr_bin = $bin ?? '';
            $newTransactionHistory->tr_remark = 'Issue Unplanned from API';
            $newTransactionHistory->save();

            DB::commit();

            return response()->json(
                [
                    'Status' => 'success',
                    'Message' => 'issues unplanned success',
                    'MessageDetail' => 'issues unplanned success',
                ],
                200,
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json(
                [
                    'Status' => 'Error',
                    'Message' => 'Internal server error',
                ],
                500,
            );
        }
    }

     public function getItemInventory(Request $request)
    {

        $data = xxinvDet::query();
        if ($request->search) {
            $data->where('xxinv_part', 'like', '%' . $request->search . '%');
        }
        $data = $data->select('xxinv_part')
            ->groupBy('xxinv_part')->orderBy('xxinv_part')->get();
        log:
        info($data);
        //$data = $data->groupBy('rd_nama_barang')->orderBy('rd_nama_barang')->get();

        return GeneralResources::collection($data);
    }

            public function getLotInventory(Request $request)
    {
        $data = xxinvDet::query();
        $data->where('xxinv_part','like', '%' . $request->item . '%');
        if ($request->search) {
            $data->where('xxinv_lot', 'like', '%' . $request->search . '%');
        }
        $data = $data->select('xxinv_lot')->groupBy('xxinv_lot')->orderBy('xxinv_lot')->get();
        //$data = $data->groupBy('rd_nomor_buku')->orderBy('rd_nomor_buku')->get();

        return GeneralResources::collection($data);
    }
}
