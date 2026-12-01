<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\GeneralResources;
use App\Models\API\PurchaseOrderDetail;
use App\Models\API\PurchaseOrderMaster;
use App\Models\Settings\ItemLocation;
use App\Models\Settings\LocationDetail;
use App\Models\Settings\User;
use App\Models\API\workOrderMaster;
use App\Models\API\workOrderDetail;
use App\Models\API\picklistMstr;
use App\Models\API\picklistWo;
use App\Models\API\picklistWoDet;
use App\Models\API\PicklistShopping;
use App\Models\API\PicklistShoppingDetail;
use App\Models\API\TransactionHistory;
use App\Models\API\xxinvDet;
use App\Models\API\xxinvDetApproval;
use App\Models\Settings\Domain;
use App\Models\API\prefixWorkOrder;
use App\Models\API\picklistHistory;
use App\Models\API\picklistLocationTo;
use App\Services\WSAServices;
use App\Services\QxtendServices;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Services\ReceiptServices;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Carbon\Carbon;

class APIPicklistShopping extends Controller
{
    public function getPicklistMstr(Request $req)
    {


        $hasil = (new WSAServices())->wsaGetPickNbr();


        $currentPick = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $wonbr = [];
        $wonbrstring = '';
        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        } else {
            $listData = $hasil[1];
        }

        foreach ($listData as $key => $value) {


            $wonbrstring = (string)$value->t_wo_nbr;

            // if (strlen($wonbrstring) == 0) {
            //     $wonbrstring = 'manual';

            //     if ($currentPick != (string)$value->t_pick_nbr) {
            //         $wonbrstring = 'manual';
            //         $currentWo = '';

            //         $detail = [];
            //         $wonbr = [];
            //         $currentPick = (string)$value->t_pick_nbr;

            //         if ($currentWo != $wonbrstring) {
            //             $currentWo = $wonbrstring;


            //             $detail[] = [
            //                 'wodpart' => (string)$value->t_wod_part,
            //                 'qtyreq' => (string)$value->t_qty,
            //                 'qtypick' => (string)$value->t_qty_pick,
            //                 'qtytopick' => (string)$value->t_qty_pick,

            //                 'qtykemasan' => (string)$value->t_qty_kemasan,
            //                 'lot' => (string)$value->t_lot,
            //                 'id' => (string)$value->t_wo_id,
            //                 'wrh' => (string)$value->t_wrh,
            //                 'level' => (string)$value->t_level,
            //                 'bin' => (string)$value->t_bin,
            //                 'dd' => (string)$value->t_duedate,
            //                 'od' => (string)$value->t_orddate,
            //                 'rd' => (string)$value->t_reldate,
            //                 'ref' => (string)$value->t_ref,
            //                 'um' => (string)$value->t_um,
            //                 'qtyoh' => (string)$value->t_qty_oh,
            //                 'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
            //                 'edfuc' => (string)$value->t_ed_fuc,
            //                 'qtyshp' => (string)$value->t_qty_shp,
            //                 'qtywip' => (string)$value->t_qty_wip,
            //                 'loc' => (string)$value->t_loc,
            //             ];

            //             $wonbr[$currentWo] = [
            //                 'wonbrnbr' => $wonbrstring,
            //                 'wopart' => '',
            //                 'woid' => (string)$value->t_wo_id,
            //                 'detail' => $detail
            //             ];

            //             $master[$currentPick] = [
            //                 'picknbr' => (string)$value->t_pick_nbr,
            //                 'site' => (string)$value->t_site,
            //                 'status' => (string)$value->t_status,

            //                 'wonbr' => $wonbr,
            //             ];
            //         } else {
            //             $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
            //                 'wodpart' => (string)$value->t_wod_part,
            //                 'qtyreq' => (string)$value->t_qty,
            //                 'qtypick' => (string)$value->t_qty_pick,
            //                 'qtytopick' => (string)$value->t_qty_pick,

            //                 'qtykemasan' => (string)$value->t_qty_kemasan,
            //                 'lot' => (string)$value->t_lot,
            //                 'id' => (string)$value->t_wo_id,
            //                 'wrh' => (string)$value->t_wrh,
            //                 'level' => (string)$value->t_level,
            //                 'bin' => (string)$value->t_bin,
            //                 'dd' => (string)$value->t_duedate,
            //                 'od' => (string)$value->t_orddate,
            //                 'rd' => (string)$value->t_reldate,
            //                 'ref' => (string)$value->t_ref,
            //                 'um' => (string)$value->t_um,
            //                 'qtyoh' => (string)$value->t_qty_oh,
            //                 'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
            //                 'edfuc' => (string)$value->t_ed_fuc,
            //                 'qtyshp' => (string)$value->t_qty_shp,
            //                 'qtywip' => (string)$value->t_qty_wip,
            //                 'loc' => (string)$value->t_loc,
            //             ];
            //         }
            //     } else {
            //         $wonbrstring = 'manual';
            //         if ($currentWo != $wonbrstring) {
            //             $currentWo = $wonbrstring;

            //             $detail[] = [
            //                 'wodpart' => (string)$value->t_wod_part,
            //                 'qtyreq' => (string)$value->t_qty,
            //                 'qtypick' => (string)$value->t_qty_pick,
            //                 'qtytopick' => (string)$value->t_qty_pick,
            //                 'qtykemasan' => (string)$value->t_qty_kemasan,
            //                 'lot' => (string)$value->t_lot,
            //                 'id' => (string)$value->t_wo_id,
            //                 'wrh' => (string)$value->t_wrh,
            //                 'level' => (string)$value->t_level,
            //                 'bin' => (string)$value->t_bin,
            //                 'dd' => (string)$value->t_duedate,
            //                 'od' => (string)$value->t_orddate,
            //                 'rd' => (string)$value->t_reldate,
            //                 'ref' => (string)$value->t_ref,
            //                 'um' => (string)$value->t_um,
            //                 'qtyoh' => (string)$value->t_qty_oh,
            //                 'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
            //                 'edfuc' => (string)$value->t_ed_fuc,
            //                 'qtyshp' => (string)$value->t_qty_shp,
            //                 'qtywip' => (string)$value->t_qty_wip,
            //                 'loc' => (string)$value->t_loc,
            //             ];
            //             $wonbr[$currentWo] = [
            //                 'wonbrnbr' => $currentWo,
            //                 'wopart' => '',
            //                 'woid' => (string)$value->t_wo_id,
            //                 'detail' => $detail
            //             ];
            //             $master[$currentPick] = [
            //                 'picknbr' => (string)$value->t_pick_nbr,
            //                 'site' => (string)$value->t_site,
            //                 'status' => (string)$value->t_status,

            //                 'wonbr' => $wonbr
            //             ];
            //         } else {
            //             $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
            //                 'wodpart' => (string)$value->t_wod_part,
            //                 'qtyreq' => (string)$value->t_qty,
            //                 'qtypick' => (string)$value->t_qty_pick,
            //                 'qtytopick' => (string)$value->t_qty_pick,
            //                 'qtykemasan' => (string)$value->t_qty_kemasan,
            //                 'lot' => (string)$value->t_lot,
            //                 'id' => (string)$value->t_wo_id,
            //                 'wrh' => (string)$value->t_wrh,
            //                 'level' => (string)$value->t_level,
            //                 'bin' => (string)$value->t_bin,
            //                 'dd' => (string)$value->t_duedate,
            //                 'od' => (string)$value->t_orddate,
            //                 'rd' => (string)$value->t_reldate,
            //                 'ref' => (string)$value->t_ref,
            //                 'um' => (string)$value->t_um,
            //                 'qtyoh' => (string)$value->t_qty_oh,
            //                 'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
            //                 'edfuc' => (string)$value->t_ed_fuc,
            //                 'qtyshp' => (string)$value->t_qty_shp,
            //                 'qtywip' => (string)$value->t_qty_wip,
            //                 'loc' => (string)$value->t_loc,
            //             ];
            //         }
            //     }
            // } else {

            if ($currentPick != (string)$value->t_pick_nbr) {

                $currentWo = '';
                $detail = [];
                $wonbr = [];
                $currentPick = (string)$value->t_pick_nbr;

                if ($currentWo != (string)$value->t_wo_nbr) {
                    $currentWo = (string)$value->t_wo_nbr;

                    $detail[] = [
                        'wodpart' => (string)$value->t_wod_part,
                        'qtyreq' => (string)$value->t_qty,
                        'qtypick' => (string)$value->t_qty_pick,
                        'qtytopick' => (string)$value->t_qty_pick,
                        'qtykemasan' => (string)$value->t_qty_kemasan,

                        'lot' => (string)$value->t_lot,
                        'id' => (string)$value->t_wo_id,
                        'wrh' => (string)$value->t_wrh,
                        'level' => (string)$value->t_level,
                        'bin' => (string)$value->t_bin,
                        'dd' => (string)$value->t_duedate,
                        'od' => (string)$value->t_orddate,
                        'rd' => (string)$value->t_reldate,
                        'ref' => (string)$value->t_ref,
                        'um' => (string)$value->t_um,
                        'qtyoh' => (string)$value->t_qty_oh,
                        'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
                        'edfuc' => (string)$value->t_ed_fuc,
                        'qtyshp' => (string)$value->t_qty_shp,
                        'qtywip' => (string)$value->t_qty_wip,
                        'loc' => (string)$value->t_loc,
                    ];
                    $wonbr[$currentWo] = [
                        'wonbrnbr' => (string)$value->t_wo_nbr,
                        'wopart' => (string)$value->t_wo_part,
                        'woid' => (string)$value->t_wo_id,
                        'detail' => $detail
                    ];
                    $master[$currentPick] = [
                        'picknbr' => (string)$value->t_pick_nbr,
                        'site' => (string)$value->t_site,
                        'status' => (string)$value->t_status,

                        'wonbr' => $wonbr
                    ];
                } else {
                    $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
                        'wodpart' => (string)$value->t_wod_part,
                        'qtyreq' => (string)$value->t_qty,
                        'qtypick' => (string)$value->t_qty_pick,
                        'qtytopick' => (string)$value->t_qty_pick,
                        'qtykemasan' => (string)$value->t_qty_kemasan,

                        'lot' => (string)$value->t_lot,
                        'id' => (string)$value->t_wo_id,
                        'wrh' => (string)$value->t_wrh,
                        'level' => (string)$value->t_level,
                        'bin' => (string)$value->t_bin,
                        'dd' => (string)$value->t_duedate,
                        'od' => (string)$value->t_orddate,
                        'rd' => (string)$value->t_reldate,

                        'ref' => (string)$value->t_ref,
                        'um' => (string)$value->t_um,
                        'qtyoh' => (string)$value->t_qty_oh,
                        'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
                        'edfuc' => (string)$value->t_ed_fuc,
                        'qtyshp' => (string)$value->t_qty_shp,
                        'qtywip' => (string)$value->t_qty_wip,
                        'loc' => (string)$value->t_loc,
                    ];
                }
            } else {
                if ($currentWo != (string)$value->t_wo_nbr) {

                    $currentWo = (string)$value->t_wo_nbr;

                    $wonbr = [];
                    $detail = [];

                    $detail[] = [
                        'wodpart' => (string)$value->t_wod_part,
                        'qtyreq' => (string)$value->t_qty,
                        'qtypick' => (string)$value->t_qty_pick,
                        'qtytopick' => (string)$value->t_qty_pick,
                        'qtykemasan' => (string)$value->t_qty_kemasan,

                        'lot' => (string)$value->t_lot,
                        'id' => (string)$value->t_wo_id,
                        'wrh' => (string)$value->t_wrh,
                        'level' => (string)$value->t_level,
                        'bin' => (string)$value->t_bin,
                        'dd' => (string)$value->t_duedate,
                        'od' => (string)$value->t_orddate,
                        'rd' => (string)$value->t_reldate,
                        'ref' => (string)$value->t_ref,
                        'um' => (string)$value->t_um,
                        'qtyoh' => (string)$value->t_qty_oh,
                        'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
                        'edfuc' => (string)$value->t_ed_fuc,
                        'qtyshp' => (string)$value->t_qty_shp,
                        'qtywip' => (string)$value->t_qty_wip,
                        'loc' => (string)$value->t_loc,
                    ];

                    // $wonbr[$currentWo] = [
                    //     'wonbrnbr' => (string)$value->t_wo_nbr,
                    //     'wopart' => (string)$value->t_wo_part,
                    //     'detail' => $detail
                    // ];

                    $master[$currentPick]['wonbr'][$currentWo] = [
                        'wonbrnbr' => (string)$value->t_wo_nbr,
                        'wopart' => (string)$value->t_wo_part,
                        'woid' => (string)$value->t_wo_id,
                        'detail' => $detail
                    ];
                } else {
                    $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
                        'wodpart' => (string)$value->t_wod_part,
                        'qtyreq' => (string)$value->t_qty,
                        'qtypick' => (string)$value->t_qty_pick,
                        'qtytopick' => (string)$value->t_qty_pick,
                        'qtykemasan' => (string)$value->t_qty_kemasan,

                        'lot' => (string)$value->t_lot,
                        'id' => (string)$value->t_wo_id,
                        'wrh' => (string)$value->t_wrh,
                        'level' => (string)$value->t_level,
                        'bin' => (string)$value->t_bin,
                        'dd' => (string)$value->t_duedate,
                        'od' => (string)$value->t_orddate,
                        'rd' => (string)$value->t_reldate,
                        'ref' => (string)$value->t_ref,
                        'um' => (string)$value->t_um,
                        'qtyoh' => (string)$value->t_qty_oh,
                        'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
                        'edfuc' => (string)$value->t_ed_fuc,
                        'qtyshp' => (string)$value->t_qty_shp,
                        'qtywip' => (string)$value->t_qty_wip,
                        'loc' => (string)$value->t_loc,
                    ];
                }
            }
            // }
        }

        return response()->json(
            [
                'DataWSA' => $master
            ],
            200
        );



        return GeneralResources::collection($data);
    }

    public function getPicklistBrowse(Request $req)
    {

        $statusreq = $req->status;
        $wonbr = $req->wonbr ?? '';
        $site = $req->site ?? '';
        $lot = $req->lot ?? '';
        // $user = $req->player;
        $status = str_replace('_', ' ', $statusreq);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status, $wonbr, $site, $lot);
        $currentPick = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $wonbr = [];
        $wonbrstring = '';

        $checkpicklistshopping = PicklistShopping::query();
        // where('ps_status', 'shopping')
        // ->where('ps_approver', $req->player)
        $checkpicklistshopping
            ->when($wonbr != '', fn($query) => $query->where('ps_number', $wonbr));
        $picklistshopping = $checkpicklistshopping->get();

        // dd($picklistshopping);
        if ($picklistshopping) {
            foreach ($picklistshopping as $check) {
                $statusps = $check->ps_status;
                $wonbrps = $check->ps_number;
                $siteps = $check->ps_site ?? '2100';
                $lotps = $check->ps_wo_lot;
                // dd($status,$wonbrps,$siteps,$lotps);
                $item = (string)$check->ps_part ?? '';
                $site = '2100';
                $lot = (string)$check->ps_lot ?? '';
                $warehouse = (string)$check->ps_warehouse ?? '';
                $level = (string)$check->ps_level ?? '';
                $bin = (string)$check->ps_bin ?? '';
                $part = $req->item;
                // dd($lot);
                // dump($warehouse,$level,$bin);
                //         $xxinvdet = xxinvDet::with('itemMaster')->where('xxinv_part', $item)
                //             ->where('xxinv_site', $site)
                //             ->where('xxinv_lot', $lot)
                //             ->where('xxinv_wrh', $warehouse)
                //             ->where('xxinv_level', $level)
                //             ->where('xxinv_bin', $bin)
                //             // ->where('xxinv_qty_wrh', '<>', null)
                //             // ->where('xxinv_qty_wrh', '>', 0)
                //             ->first();


                //         // dd($wonbrps,$status,$siteps,$lotps);
                //         $status = '';
                //         $hasil = (new WSAServices())->wsaGetPickDetail($status, $part, $lotps);
                //         if ($hasil[0] == 'false') {
                //             return response()->json([
                //                 'Status' => 'Error',
                //                 'Message' => "Data Not Found."
                //             ], 422);
                //         } else {
                //             $listData = $hasil[1];
                //             // dd($hasil);
                //             // dump($listData);

                //             foreach ($listData as $key => $value) {

                //                 $currentWo = '';

                //                 if ($xxinvdet) {
                //                     if (
                //                         strtolower($xxinvdet->xxinv_loc) == strtolower($value->t_loc)
                //                         && strtolower($xxinvdet->xxinv_lot) == strtolower($value->t_lot)
                //                         && strtolower($xxinvdet->xxinv_part) == strtolower($value->t_comp)
                //                     ) {
                //                         // dd((string)$value->t_nbr);

                //                         if ($currentWo != (string)$value->t_nbr) {
                //                             $currentWo = (string)$value->t_nbr;

                //                             $locationlist[] =  [
                //                                 // 'id' => (string)$value->t_id ?? '',
                //                                 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                //                                 'level' => (string)$xxinvdet->xxinv_level ?? '',
                //                                 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                //                                 'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                //                                 'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                //                                 'loc' => (string)$value->xxinv_loc ?? '',
                //                                 'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                //                             ];


                //                             // dd('b');
                //                             $detail[] = [
                //                                 'wodpart' => (string)$value->t_comp ?? '',
                //                                 'qtyreq' => (string)$value->t_qty ?? '',
                //                                 'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                //                                 // (string)$value->t_qty ?? '',
                //                                 'qtytopick' => (string)$value->t_qty ?? '',
                //                                 'qtykemasan' => (string)$value->t_qty_kem ?? '',
                //                                 'lot' => (string)$value->t_lot ?? '',
                //                                 'id' => (string)$value->t_id ?? '',
                //                                 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                //                                 'level' => (string)$xxinvdet->xxinv_level ?? '',
                //                                 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                //                                 'dd' => (string)$value->t_duedate ?? '',
                //                                 'od' => (string)$value->t_orddate ?? '',
                //                                 'rd' => (string)$value->t_reldate ?? '',
                //                                 'ref' => (string)$value->t_ref ?? '',
                //                                 'um' => (string)$value->t_um ?? '',
                //                                 'qtyoh' => (string)$value->t_qty_oh ?? '',
                //                                 'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                //                                 'edfuc' => (string)$value->t_ed_fuc ?? '',
                //                                 'qtyshp' => (string)$value->t_qty_shp ?? '',
                //                                 'qtywip' => (string)$value->t_qty_wip ?? '',
                //                                 'loc' => (string)$value->t_loc ?? '',
                //                                 'locationlist' => $locationlist
                //                             ];
                //                             // dd('a');
                //                             $wonbr[$currentWo] = [
                //                                 'wonbrnbr' => (string)$value->t_nbr,
                //                                 'wopart' => (string)$value->t_part,
                //                                 'site' => (string)$value->t_site ?? '',
                //                                 'woid' => (string)$value->t_id,
                //                                 'detail' => $detail
                //                             ];
                //                         } else {
                //                             $locationlist[] =  [
                //                                 // 'id' => (string)$value->t_id ?? '',
                //                                 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                //                                 'level' => (string)$xxinvdet->xxinv_level ?? '',
                //                                 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                //                                 'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                //                                 'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                //                                 'loc' => (string)$value->xxinv_loc ?? '',
                //                                 'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                //                             ];
                //                             $wonbr[$currentWo]['detail'][] = [
                //                                 'wodpart' => (string)$value->t_comp,
                //                                 'qtyreq' => (string)$value->t_qty,
                //                                 'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                //                                 // (string)$value->t_qty ?? '',

                //                                 'qtytopick' => (string)$value->t_qty_pick,
                //                                 'qtykemasan' => (string)$value->t_qty_kem,
                //                                 'lot' => (string)$value->t_lot,
                //                                 'id' => (string)$value->t_id,
                //                                 'wrh' => (string)$xxinvdet->xxinv_wrh,
                //                                 'level' => (string)$xxinvdet->xxinv_level,
                //                                 'bin' => (string)$xxinvdet->xxinv_bin,
                //                                 'dd' => (string)$value->t_duedate,
                //                                 'od' => (string)$value->t_orddate,
                //                                 'rd' => (string)$value->t_reldate,
                //                                 'ref' => (string)$value->t_ref,
                //                                 'um' => (string)$value->t_um,
                //                                 'qtyoh' => (string)$value->t_qty_oh,
                //                                 'qtytopickkemasan' => (string)$value->t_qty_kem,
                //                                 'edfuc' => (string)$value->t_ed_fuc,
                //                                 'qtyshp' => (string)$value->t_qty_shp,
                //                                 'qtywip' => (string)$value->t_qty_wip,
                //                                 'loc' => (string)$value->t_loc,
                //                                 'locationlist' => $locationlist
                //                             ];
                //                         }
                //                     }
                //                 }
                //             }
                //         }
                //     }


                //     return response()->json(
                //         [
                //             'DataWSA' => $wonbr
                //         ],
                //         200
                //     );
                // } else {

                //     return response()->json([
                //         'Status' => 'Error',
                //         'Message' => "Data Not Found."
                //     ], 422);
                // }

                $statusreq = $req->status;
                // $wonbr = $req->wonbr ?? '';
                $site = $req->site ?? '';
                $batch = $req->lot ?? '';
                $part = $req->item ?? '';
                if ($batch == 'null') {
                    $batch = '';
                }

                // $user = $req->player;
                $status = str_replace('_', ' ', $statusreq);
                // $hasil = (new WSAServices())->wsaGetPickDetail($status);
                // $hasil = (new WSAServices())->wsaGetPickDetail($status, $wonbr, $site, $lot);
                $currentPick = '';
                $currentItem = '';
                $currentWo = '';
                $detail = [];
                $master = [];
                $wonbrarray = [];
                $wonbrstring = '';
                // if ($hasil[0] == 'false') {
                //     return response()->json([
                //         'Status' => 'Error',
                //         'Message' => "Data Not Found."
                //     ], 422);
                // } else {
                //     $listData = $hasil[1];
                // }    

                $checkpicklistshopping = PicklistShopping::with('getPicklistShoppingDetail')->where('ps_status', $statusreq)
                    ->where('ps_approver', $req->player)
                    ->when($part != '', fn($query) => $query->where('ps_wo_part', $part))
                    ->when($batch != '', fn($query) => $query->where('ps_wo_batch', $batch))
                    ->get();

                if ($checkpicklistshopping) {

                    $currentWo = '';
                    foreach ($checkpicklistshopping as $check) {
                        $statusps = $check->ps_status;
                        $wonbrps = $check->ps_number;
                        $siteps = $check->ps_site ?? '2100';
                        $lotps = $check->ps_wo_lot;
                        // dd($status,$wonbrps,$siteps,$lotps);
                        $item = (string)$check->ps_part ?? '';
                        $site = '2100';
                        $lot = (string)$check->ps_lot ?? '';
                        $wrh = $check->ps_warehouse ?? '';
                        $level = $check->ps_level ?? '';
                        $bin = $check->ps_bin ?? '';
                        $loc = $check->getPicklistShoppingDetail[0]->psd_loc ?? '';


                        $xxinvdet = xxinvDet::with('itemMaster')->where('xxinv_part', $item)
                            ->where('xxinv_site', $site)
                            ->where('xxinv_lot', $lot)
                            ->where('xxinv_wrh', $wrh)
                            ->where('xxinv_level', $level)
                            ->where('xxinv_bin', $bin);
                        if ($statusreq == 'Receipt') {
                            $xxinvdet->where('xxinv_loc', 'WIP');
                        } else {
                            $xxinvdet->where('xxinv_loc', $loc);
                        }




                        $xxinvdet = $xxinvdet->first();


                        $status = '';





                        $locationlist = [];
                        if ($xxinvdet) {


                            if ($currentWo != (string)$check->ps_number) {
                                $detail = [];

                                $currentWo = (string)$check->ps_number;
                                $locationlist[] =  [
                                    // 'id' => (string)$value->t_id ?? '',
                                    'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                    'status' => (string)$check->ps_status ?? '',
                                    'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                    'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                                    'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                    'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',

                                ];


                                $detail[] = [
                                    'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                                    'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                                    'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                    // (string)$value->t_qty ?? '',
                                    'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                                    'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                    'lot' => (string)$check->ps_lot ?? '',
                                    'id' => (string)$check->ps_wo_lot ?? '',
                                    'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                                    'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                                    'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                                    'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                                    'um' => (string)$xxinvdet->itemMaster->im_item_um ?? '',
                                    'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                                    'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                    'edfuc' =>  '',
                                    'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',

                                    'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                                    'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                    'locationlist' => $locationlist
                                ];
                                // dd('a');
                                $wonbrarray[$currentWo] = [
                                    'wonbrnbr' => (string)$check->ps_number,
                                    'wopart' => (string)$check->ps_part,
                                    'site' => (string)$check->getPicklistShoppingDetail[0]->psd_site ?? '',
                                    'woid' => (string)$check->ps_wo_lot,
                                    'wopart' => (string)$check->ps_wo_part,
                                    'detail' => $detail
                                ];
                            } else {
                                $locationlist[] =  [
                                    // 'id' => (string)$value->t_id ?? '',
                                    'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                    'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                    'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                    'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                    'status' => (string)$check->ps_status ?? '',
                                ];

                                $wonbrarray[$currentWo]['detail'][] = [
                                    'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                                    'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                                    'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                    // (string)$value->t_qty ?? '',
                                    'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                                    'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                    'lot' => (string)$check->ps_lot ?? '',
                                    'id' => (string)$check->ps_wo_lot ?? '',
                                    'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                                    'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                                    'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                                    'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                                    'um' => (string)$xxinvdet->itemMaster->im_item_um ?? '',
                                    'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                                    'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                    'edfuc' =>  '',
                                    'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                                    'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                                    'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                    'locationlist' => $locationlist
                                ];
                            }
                        }
                    }
                }
            }
        }
        return response()->json(
            [
                'DataWSA' => $wonbr
            ],
            200
        );
    }
    public function getPicklistDet(Request $req)
    {

        $statusreq = $req->status;
        // $wonbrreq = $req->wonbr ?? '';
        $part = $req->part;
        $batch = $req->wonbr ?? '';
        $site = $req->site ?? '';
        $lot = $req->lot ?? '';
        // $user = $req->player;
        $status = str_replace('_', ' ', $statusreq);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status);
        $currentPick = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $currentpart = [];
        $currentlot = [];
        $wonbr = [];
        $locationlist  = [];
        $wonbrstring = '';

        $hasil = (new WSAServices())->wsaGetPickDetail($status, $part, $lot);


        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        } else {
            $listData = $hasil[1];
        }

        $currentWo = '';
        foreach ($listData as $key => $value) {
            $item = (string)$value->t_comp ?? '';
            $site = (string)$value->t_site == '' || (string)$value->t_site == null ? '2100' : (string)$value->t_site;
            $lot = (string)$value->t_lot ?? '';

            // // ppicklist shopping
            // $picklist = picklistShopping::query();
            // $picklist->where('ps_approver', Auth::user()->username);
            // $picklist->where('ps_number', (string)$value->t_nbr);
            // $picklist->where('ps_wo_lot', (string)$value->t_id);
            // $picklist->where('ps_part', (string)$value->t_comp);
            // $picklist->where('ps_lot', (string)$value->t_lot);
            // $picklist->where('ps_status', '=', $status);

            // if ($status == 'PICK') {
            //     $picklist->orwhere('ps_status', '=', 'shopping');
            // }

            // $picklistRecord  = $picklist->first();
            // if (!$picklistRecord) {



            //new function
            $wonbrstring = (string)$value->t_wo_nbr;

            // dd($xxinvdet, $item, $site, $lot);
            // dd((string)$value->t_comp);
            // if ($currentPick != (string)$value->t_pick_nbr) {
            // dd($xxinvdet);



            // $picklistshopping = picklistShopping::where('ps_number', (string)$value->t_nbr)
            //     ->when($status != '', fn($query) => $query->where('ps_status', $status))
            //     // ->where('ps_part', $item)
            //     // ->where('ps_lot', $lot)
            //     ->first();
            // if (!$picklistshopping) {

            // dd($currentWo,$value->t_nbr);
            if ($currentWo != (string)$value->t_nbr) {

                $currentWo = (string)$value->t_nbr;
                // log::info('test');

                if ($currentpart != $item || $currentlot != $lot) {
                    $locationlist = [];
                    $currentpart = $item;
                    $currentlot = $lot;

                    $xxinvdet = xxinvDet::where('xxinv_part', $item)
                        // ->when($item !== '', fn($query) => $query->where('xxinv_part', $item))
                        // ->when($site !== '', fn($query) => $query->where('xxinv_site', $site))
                        // ->when($lot !== '', fn($query) => $query->where('xxinv_lot', $lot))
                        ->where('xxinv_site', $site)

                        ->where('xxinv_lot', $lot)
                        // ->where('xxinv_qty_wrh', '<>', null)
                        // ->where('xxinv_qty_wrh', '>', 0)
                        ->get();
                    // dd($xxinvdet);
                    // log::info('item '. $item . ' site '. $site. ' lot '. $lot);
                    if (count($xxinvdet) > 0) {

                        if ($status != 'PICK') {

                            $picklist = picklistShopping::query();
                            $picklist->where('ps_approver', Auth::user()->username);
                            $picklist->where('ps_number', (string)$value->t_nbr);
                            $picklist->where('ps_wo_lot', (string)$value->t_batch);
                            $picklist->where('ps_part', (string)$value->t_comp);
                            $picklist->where('ps_lot', (string)$value->t_lot);
                            $picklist->where('ps_status', '=', $status);
                            $picklistRecord  = $picklist->first();

                            if ($picklistRecord) {
                                foreach ($xxinvdet as $xxinvdet) {
                                    if (strtolower($xxinvdet->xxinv_part) == strtolower($item) && strtolower($xxinvdet->xxinv_lot) == strtolower($lot) && strtolower($xxinvdet->xxinv_site) == strtolower($site)) {

                                        $locationlist[] =  [
                                            // 'id' => (string)$value->t_id ?? '',
                                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                            'status' => (string)$picklistRecord->ps_status ?? '',
                                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                        ];
                                    }
                                }

                                // dd('b');
                                $detail[] = [
                                    'wodpart' => (string)$value->t_comp ?? '',
                                    'qtyreq' => (string)$value->t_qty ?? '',
                                    'qtypick' => (string)$value->xxinv_qty_pick ?? '',
                                    'qtytopick' => (string)$value->t_qty_pick ?? '',
                                    'qtykemasan' => (string)$value->t_qty_kem ?? '',
                                    'lot' => (string)$value->t_lot ?? '',
                                    'id' => (string)$value->t_id ?? '',
                                    // 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    // 'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    // 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'dd' => (string)$value->t_duedate ?? '',
                                    'od' => (string)$value->t_orddate ?? '',
                                    'rd' => (string)$value->t_reldate ?? '',
                                    'ref' => (string)$value->t_ref ?? '',
                                    'um' => (string)$value->t_um ?? '',
                                    'qtyoh' => (string)$value->t_qty_oh ?? '',
                                    'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                                    'edfuc' => (string)$value->t_ed_fuc ?? '',
                                    'qtyshp' => (string)$value->t_qty_shp ?? '',
                                    'qtywip' => (string)$value->t_qty_wip ?? '',
                                    'loc' => (string)$value->t_loc ?? '',
                                    'oldloc' => (string)$value->t_loc ?? '',
                                    'locationlist' => $locationlist
                                ];

                                // dd('a');
                                $wonbr[$currentWo] = [
                                    'wonbrnbr' => (string)$value->t_nbr,
                                    'wopart' => (string)$value->t_part,
                                    'site' => (string)$value->t_site ?? '',
                                    'woid' => (string)$value->t_batch ?? '',
                                    'wobatch' => (string)$value->t_batch ?? '',
                                    'detail' => $detail
                                ];
                            }
                        } else {
                            $picklist = picklistShopping::query();
                            // $picklist->where('ps_approver', Auth::user()->username);
                            $picklist->where('ps_number', (string)$value->t_nbr);
                            $picklist->where('ps_wo_lot', (string)$value->t_batch);
                            $picklist->where('ps_part', (string)$value->t_comp);
                            $picklist->where('ps_lot', (string)$value->t_lot);
                            $picklist->where('ps_status', '<>', 'PICK');
                            $picklistRecord  = $picklist->first();
                            //   if($value->t_nbr == 'woimi-2'){

                            // }

                            if (!$picklistRecord) {

                                foreach ($xxinvdet as $xxinvdet) {
                                    if (strtolower($xxinvdet->xxinv_part) == strtolower($item) && strtolower($xxinvdet->xxinv_lot) == strtolower($lot) && strtolower($xxinvdet->xxinv_site) == strtolower($site)) {
                                        $locationlist[] =  [
                                            // 'id' => (string)$value->t_id ?? '',
                                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                            'status' => (string)$status ?? '',
                                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                        ];
                                    }
                                }

                                // dd('b');
                                $detail[] = [
                                    'wodpart' => (string)$value->t_comp ?? '',
                                    'qtyreq' => (string)$value->t_qty ?? '',
                                    'qtypick' => (string)$value->t_qty_pick ?? '',
                                    'qtytopick' => (string)$value->t_qty_pick ?? '',
                                    'qtykemasan' => (string)$value->t_qty_kem ?? '',
                                    'lot' => (string)$value->t_lot ?? '',
                                    'id' => (string)$value->t_id ?? '',
                                    // 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                    // 'level' => (string)$xxinvdet->xxinv_level ?? '',
                                    // 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                    'dd' => (string)$value->t_duedate ?? '',
                                    'od' => (string)$value->t_orddate ?? '',
                                    'rd' => (string)$value->t_reldate ?? '',
                                    'ref' => (string)$value->t_ref ?? '',
                                    'um' => (string)$value->t_um ?? '',
                                    'qtyoh' => (string)$value->t_qty_oh ?? '',
                                    'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                                    'edfuc' => (string)$value->t_ed_fuc ?? '',
                                    'qtyshp' => (string)$value->t_qty_shp ?? '',
                                    'qtywip' => (string)$value->t_qty_wip ?? '',
                                    'loc' => (string)$value->t_loc ?? '',
                                    'oldloc' => (string)$value->t_loc ?? '',
                                    'locationlist' => $locationlist
                                ];

                                // dd('a');
                                $wonbr[$currentWo] = [
                                    'wonbrnbr' => (string)$value->t_nbr,
                                    'wopart' => (string)$value->t_part,
                                    'site' => (string)$value->t_site ?? '',
                                    'woid' => (string)$value->t_batch ?? '',
                                    'wobatch' => (string)$value->t_batch ?? '',
                                    'detail' => $detail
                                ];
                            }
                        }
                    }
                }



                // $master[$currentPick] = [
                //     'picknbr' => (string)$value->t_pick_nbr,
                //     'site' => (string)$value->t_site,
                //     'status' => (string)$value->t_status,

                //     'wonbr' => $wonbr
                // ];
                // dd($wonbr);

            } else {
                // $xxinvdet = xxinvDet::where('xxinv_part', $item)
                //     // ->when($item !== '', fn($query) => $query->where('xxinv_part', $item))
                //     // ->when($site !== '', fn($query) => $query->where('xxinv_site', $site))
                //     // ->when($lot !== '', fn($query) => $query->where('xxinv_lot', $lot))
                //     ->where('xxinv_site', $site)
                //     ->where('xxinv_lot', $lot)
                //     ->get();
                // if ($xxinvdet) {
                //     foreach ($xxinvdet as $xxinvdet) {
                //         $locationlist[] =  [
                //             'id' => (string)$value->t_id ?? '',
                //             'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                //             'level' => (string)$xxinvdet->xxinv_level ?? '',
                //         ];
                //     }
                // }

                if ($currentpart != $item || $currentlot != $lot) {

                    //    dd('stop',$item,$currentpart,$lot,$currentlot);
                    // dump($currentpart);
                    // dump($item);
                    $locationlist = [];
                    $currentpart = $item;
                    $currentlot = $lot;
                    $xxinvdet = xxinvDet::where('xxinv_part', $item)
                        // ->when($item !== '', fn($query) => $query->where('xxinv_part', $item))
                        // ->when($site !== '', fn($query) => $query->where('xxinv_site', $site))
                        // ->when($lot !== '', fn($query) => $query->where('xxinv_lot', $lot))
                        ->where('xxinv_part', $item)
                        ->where('xxinv_lot', $lot)
                        ->where('xxinv_site', $site)
                        ->where('xxinv_qty_wrh', '<>', null)
                        ->where('xxinv_qty_wrh', '>', 0)
                        // ->where('xxinv_lot', $lot)
                        ->get();
                    if (count($xxinvdet) > 0) {
                        if ($status != 'PICK') {
                            $picklist = picklistShopping::query();
                            $picklist->where('ps_approver', Auth::user()->username);
                            $picklist->where('ps_number', (string)$value->t_nbr);
                            $picklist->where('ps_wo_lot', (string)$value->t_batch);
                            $picklist->where('ps_part', (string)$value->t_comp);
                            $picklist->where('ps_lot', (string)$value->t_lot);
                            $picklist->where('ps_status', '<>', $status);
                            $picklistRecord  = $picklist->first();

                            if (!$picklistRecord) {
                                foreach ($xxinvdet as $xxinvdet) {
                                    if ($xxinvdet->xxinv_part == $item && $xxinvdet->xxinv_lot == $lot && $xxinvdet->xxinv_site == $site) {

                                        $locationlist[] =  [
                                            // 'id' => (string)$value->t_id ?? '',
                                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                        ];
                                    }
                                }
                                $wonbr[$currentWo]['detail'][] = [
                                    'wodpart' => (string)$value->t_comp,
                                    'qtyreq' => (string)$value->t_qty,
                                    'qtypick' => (string)$value->t_qty_pick,
                                    'qtytopick' => (string)$value->t_qty_pick,
                                    'qtykemasan' => (string)$value->t_qty_kem,
                                    'lot' => (string)$value->t_lot,
                                    'id' => (string)$value->t_id,
                                    // 'wrh' => (string)$xxinvdet->xxinv_wrh,
                                    // 'level' => (string)$xxinvdet->xxinv_level,
                                    // 'bin' => (string)$xxinvdet->xxinv_bin,
                                    'dd' => (string)$value->t_duedate,
                                    'od' => (string)$value->t_orddate,
                                    'rd' => (string)$value->t_reldate,
                                    'ref' => (string)$value->t_ref,
                                    'um' => (string)$value->t_um,
                                    'qtyoh' => (string)$value->t_qty_oh,
                                    'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
                                    'edfuc' => (string)$value->t_ed_fuc,
                                    'qtyshp' => (string)$value->t_qty_shp,
                                    'qtywip' => (string)$value->t_qty_wip,
                                    'loc' => (string)$value->t_loc,
                                ];
                            }
                        } else {


                            $picklist = picklistShopping::query();
                            // $picklist->where('ps_approver', Auth::user()->username);
                            $picklist->where('ps_number', (string)$value->t_nbr);
                            $picklist->where('ps_wo_lot', (string)$value->t_batch);
                            $picklist->where('ps_part', (string)$value->t_comp);
                            $picklist->where('ps_lot', (string)$value->t_lot);
                            $picklist->where('ps_status', '<>', (string)$status);
                            $picklistRecord  = $picklist->first();

                            if (!$picklistRecord) {
                                foreach ($xxinvdet as $xxinvdet) {
                                    //                  if($item == 'TAZBA' and $lot =='lot10'){
                                    //     // dd('stop');
                                    //     dd($currentpart,$item,$currentlot,$lot,$currentpart != $item || $currentlot != $lot,$picklistRecord,
                                    //     $xxinvdet->xxinv_part == $item ,$xxinvdet);
                                    //     dd($currentpart != $item && $currentlot != $lot);
                                    // }

                                    if (strtolower($xxinvdet->xxinv_part) == strtolower($item) && strtolower($xxinvdet->xxinv_lot) == strtolower($lot) && $xxinvdet->xxinv_site == $site) {

                                        $locationlist[] =  [
                                            // 'id' => (string)$value->t_id ?? '',
                                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                        ];
                                    }
                                }

                                if (empty($wonbr[$currentWo])) {
                                    $detail[] = [
                                        'wodpart' => (string)$value->t_comp ?? '',
                                        'qtyreq' => (string)$value->t_qty ?? '',
                                        'qtypick' => (string)$value->t_qty_pick ?? '',
                                        'qtytopick' => (string)$value->t_qty_pick ?? '',
                                        'qtykemasan' => (string)$value->t_qty_kem ?? '',
                                        'lot' => (string)$value->t_lot ?? '',
                                        'id' => (string)$value->t_id ?? '',
                                        // 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                        // 'level' => (string)$xxinvdet->xxinv_level ?? '',
                                        // 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                        'dd' => (string)$value->t_duedate ?? '',
                                        'od' => (string)$value->t_orddate ?? '',
                                        'rd' => (string)$value->t_reldate ?? '',
                                        'ref' => (string)$value->t_ref ?? '',
                                        'um' => (string)$value->t_um ?? '',
                                        'qtyoh' => (string)$value->t_qty_oh ?? '',
                                        'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                                        'edfuc' => (string)$value->t_ed_fuc ?? '',
                                        'qtyshp' => (string)$value->t_qty_shp ?? '',
                                        'qtywip' => (string)$value->t_qty_wip ?? '',
                                        'loc' => (string)$value->t_loc ?? '',
                                        'oldloc' => (string)$value->t_loc ?? '',
                                        'locationlist' => $locationlist
                                    ];

                                    // dd('a');
                                    $wonbr[$currentWo] = [
                                        'wonbrnbr' => (string)$value->t_nbr,
                                        'wopart' => (string)$value->t_part,
                                        'site' => (string)$value->t_site ?? '',
                                        'woid' => (string)$value->t_batch ?? '',
                                        'wobatch' => (string)$value->t_batch ?? '',
                                        'detail' => $detail
                                    ];
                                } else {
                                    $wonbr[$currentWo]['detail'][] = [
                                        'wodpart' => (string)$value->t_comp ?? '',
                                        'qtyreq' => (string)$value->t_qty ?? '',
                                        'qtypick' => (string)$value->t_qty_pick ?? '',
                                        'qtytopick' => (string)$value->t_qty_pick ?? '',
                                        'qtykemasan' => (string)$value->t_qty_kem ?? '',
                                        'lot' => (string)$value->t_lot ?? '',
                                        'id' => (string)$value->t_id ?? '',
                                        // 'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                        // 'level' => (string)$xxinvdet->xxinv_level ?? '',
                                        // 'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                        'dd' => (string)$value->t_duedate ?? '',
                                        'od' => (string)$value->t_orddate ?? '',
                                        'rd' => (string)$value->t_reldate ?? '',
                                        'ref' => (string)$value->t_ref ?? '',
                                        'um' => (string)$value->t_um ?? '',
                                        'qtyoh' => (string)$value->t_qty_oh ?? '',
                                        'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                                        'edfuc' => (string)$value->t_ed_fuc ?? '',
                                        'qtyshp' => (string)$value->t_qty_shp ?? '',
                                        'qtywip' => (string)$value->t_qty_wip ?? '',
                                        'loc' => (string)$value->t_loc ?? '',
                                        'oldloc' => (string)$value->t_loc ?? '',
                                        'locationlist' => $locationlist
                                    ];
                                }
                            }
                        }
                    }
                }
            }
            // }
        }

        // dd($wonbr);
        if (count($wonbr) == 0) {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        }
        foreach ($wonbr as &$wo) {
            foreach ($wo['detail'] as &$det) {
                if (!empty($det['locationlist'])) {
                    usort($det['locationlist'], function ($a, $b) {
                        $aWip = strtoupper($a['loc']) === 'WIP' ? 0 : 1;
                        $bWip = strtoupper($b['loc']) === 'WIP' ? 0 : 1;
                        return $aWip <=> $bWip;
                    });
                }
            }
            unset($det);
        }
        unset($wo);
        return response()->json(
            [
                'DataWSA' => $wonbr
            ],
            200
        );



        return GeneralResources::collection($data);
    }
    public function wsaSendQtyPick(Request $req)
    {
        $data = $req->all();
        // log::info($data);
        // dd('stop');

        $countupdated = 0;

        DB::beginTransaction();
        try {
            $approver = $data['approver'];
            // $picknbr = $data['data']['picknbr'];
            $site = $data['site'] ?? '2100';
            // $loc = $data['data']['loc'];
            $wonbrlist = $data;
            foreach ($wonbrlist as $key => $wo) {

                if ($key == 'data') {

                    foreach ($wo['detail'] as  $det) {

                        foreach ($det['locationlist'] as $locdet) {

                            if (isset($locdet['qtyloc']) && $locdet['qtyloc'] != 0) {

                                // if ($wo['wonbrnbr'] == 'manual') {
                                //     $wonbr = '';
                                // } else {
                                    
                                // }
                                $wonbr = $wo['wonbrnbr'];
                                $wopart = $wo['wopart'];
                                $wobatch = $wo['wobatch'];
                                $wolot = $wo['woid'];
                                $wodpart = $det['wodpart'];
                                $lot = $det['lot'];
                                $wrh = $locdet['wrh'];
                                $level = $locdet['level'];
                                $bin = $locdet['bin'];
                                $qty = $locdet['qtyloc'];
                                $edfuc = $det['edfuc'];
                                $qtypick = $det['qtypick'];
                                $loc = $det['loc'];
                                $oldloc = $locdet['loc'];

                               
                                $domain = Domain::first();
                                $domainCode = $domain->domain ?? '';

                                $xxinvdet = xxinvDet::where('xxinv_domain', $domainCode)
                                    ->where('xxinv_part', $wodpart)
                                    ->where('xxinv_site', $site)
                                    ->where('xxinv_loc', $oldloc)
                                    ->where('xxinv_lot', $lot)
                                    ->where('xxinv_wrh', $wrh)
                                    ->where('xxinv_level', $level)
                                    ->where('xxinv_bin', $bin)
                                    ->first();


                                if ($xxinvdet) {
                                    // $xxinvdet->xxinv_qty_shp = $xxinvdet->xxinv_qty_shp + $qty;
                                    // $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh - $qty;
                                    // $xxinvdet->xxinv_qty_shp = $qty;
                                    $qtysisa = $xxinvdet->xxinv_qtyoh;

                                    $qtykemasan = $det['qtytopick'];
                                    $requested = $qty;
                                    $qtyreq = $det['qtyreq'];
                                    $toTake = 0;

                                    // $packs = ceil($qtykemasan / $requested); 
                                    // if($qtykemasan > $requested){

                                    // }
                                    // $toTake = $packs * $qtykemasan;
                                    //cek WIP
                                    if ($oldloc == 'WIP') {

                                        if ($xxinvdet->xxinv_qtyoh < $requested) {

                                            // find another qty wip
                                            $xxinvdetblt = xxinvDet::where('xxinv_domain', $domainCode)
                                                ->where('xxinv_part', $wodpart)
                                                ->where('xxinv_site', $site)
                                                ->where('xxinv_loc', '!=', 'WIP')
                                                ->where('xxinv_lot', $lot)
                                                ->where('xxinv_wrh', $wrh)
                                                ->where('xxinv_level', $level)
                                                ->where('xxinv_bin', $bin)
                                                ->first();
                                            if ($xxinvdetblt) {

                                                // $sisa = $requested - $qtysisa;
                                                // if ($qtykemasan > $sisa) {
                                                //     $toTake = $sisa;
                                                // } else {
                                                //     if ($qtykemasan != $sisa) {
                                                //         $packs = ceil($sisa / $qtykemasan);
                                                //         $toTake = $packs * $qtykemasan;
                                                //     } else {
                                                //         $toTake = $sisa;
                                                //     }
                                                // }
                                                if (($requested + $xxinvdetblt->xxinv_qty_pick) <= $xxinvdetblt->xxinv_qtyoh) {
                                                    // if (($toTake + $xxinvdetblt->xxinv_qty_pick) <= $xxinvdetblt->xxinv_qtyoh) {
                                                    $xxinvdetblt->xxinv_qty_pick += $requested;
                                                    $xxinvdetblt->save();
                                                    $xxinvdet->xxinv_qty_pick = $qtysisa;
                                                    $xxinvdet->xxinv__dec02 = $qtyreq;
                                                    $xxinvdet->xxinv__chr02 = $edfuc;
                                                    $xxinvdet->save();
                                                }
                                            }
                                        } else {
                                            $xxinvdet->xxinv_qty_pick = $xxinvdet->xxinv_qty_pick + $requested;
                                            $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qtyoh - $requested - $xxinvdet->xxinv_qty_wip;
                                            $xxinvdet->xxinv__dec02 = $qtyreq;
                                            $xxinvdet->xxinv__chr02 = $edfuc;
                                            $xxinvdet->save();

                                            // return response()->json([
                                            //     'Status' => 'Error',
                                            //     'Message' => "Qty Pick WIP Tidak Cukup untuk Part : " . $wodpart . " Lot : " . $lot
                                            // ], 422);
                                        }
                                    } else {
                                        // if ($qtykemasan > $requested) {
                                        //     $toTake = $qtykemasan;
                                        // } else {
                                        //     if ($qtykemasan != $requested) {
                                        //         $packs = ceil($requested / $qtykemasan);
                                        //         $toTake = $packs * $qtykemasan;
                                        //     } else {
                                        //         $toTake = $requested;
                                        //     }
                                        // }
                                        //  log::info($toTake);
                                        //  log::info($packs);
                                        //  log::info($det);
                                        //  log::info($qtykemasan);
                                        //  log::info($requested);
                                        //  log::info(($requested / $qtykemasan));
                                        //  log::info('stop');
                                        //  DB::rollBack();
                                        // dd('stop');
                                        $xxinvdet->xxinv_qty_pick = $xxinvdet->xxinv_qty_pick + $requested;
                                        $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qtyoh - $requested;
                                        $xxinvdet->xxinv__dec02 = $qtyreq;
                                        $xxinvdet->xxinv__chr02 = $edfuc;
                                        // $xxinvdet->xxinv_loc = $loc;
                                        $xxinvdet->save();
                                    }



                                    $countupdated++;

                                    // $hasil = (new WSAServices())->wsaGetPickDetail($status, $part, $lot);
                                    // log::info($hasil[0]);
                                    // if ($hasil[0] == 'false') {
                                    //     return response()->json([
                                    //         'Status' => 'Error',
                                    //         'Message' => "Data Not Found."
                                    //     ], 422);
                                    // } else {
                                    //     $listData = $hasil[1];
                                    // }

                                    $checkpicklistshopping = PicklistShopping::where('ps_number', $wonbr)
                                        ->where('ps_part', $wodpart)
                                        ->where('ps_lot', $lot)
                                        ->where('ps_wo_lot', $wolot)
                                        ->where('ps_status', 'shopping')
                                        ->where('ps_warehouse', $wrh)
                                        ->where('ps_level', $level)
                                        ->where('ps_bin', $bin)
                                        ->where('ps_loc',$oldloc)
                                        ->first();
                                    if (!$checkpicklistshopping) {
                                        // log::info('masuk');
                                        $shopping = new PicklistShopping();
                                        $shopping->ps_number = $wonbr;
                                        $shopping->ps_approver = $approver;
                                        $shopping->ps_part = $wodpart;
                                        $shopping->ps_lot = $lot;
                                        $shopping->ps_wo_lot = $wolot;
                                        $shopping->ps_warehouse = $wrh;
                                        $shopping->ps_level = $level;
                                        $shopping->ps_bin = $bin;
                                        $shopping->ps_status = "shopping";
                                        $shopping->ps_wo_part = $wopart;
                                        $shopping->ps_wo_batch = $wobatch;
                                        $shopping->ps_loc = $oldloc;
                                        $shopping->save();

                                        $shoppingdetail = new PicklistShoppingDetail();
                                        $shoppingdetail->ps_id = $shopping->id;
                                        $shoppingdetail->psd_nbr = $wonbr;
                                        $shoppingdetail->psd_part = $wodpart;
                                        $shoppingdetail->psd_lot = $lot;
                                        $shoppingdetail->psd_site = $site;
                                        $shoppingdetail->psd_loc = $oldloc;
                                        $shoppingdetail->psd_wh = $wrh;
                                        $shoppingdetail->psd_level = $level;
                                        $shoppingdetail->psd_bin = $bin;
                                        $shoppingdetail->psd_qty_req = $det['qtyreq'] ?? 0;
                                        $shoppingdetail->psd_qty_picked = $qty;
                                        $shoppingdetail->psd_qty_topick = $det['qtytopick'] ?? 0;
                                        $shoppingdetail->psd_qty_kemasan = $det['qtykem'] ?? 0;

                                        $shoppingdetail->psd_status = "shopping";
                                        $shoppingdetail->psd_approver = $approver;
                                        $shoppingdetail->save();
                                    } else {
                                        $checkpicklistshopping->ps_status = "shopping";
                                        $checkpicklistshopping->ps_wo_part = $wopart;
                                        $checkpicklistshopping->ps_wo_batch = $wobatch;
                                        $checkpicklistshopping->save();
                                        $picklistshoppingdetail = PicklistShoppingDetail::where('psd_nbr', $wonbr)
                                            ->where('psd_part', $wodpart)
                                            ->where('psd_lot', $lot)
                                            ->where('psd_site', $site)
                                            ->where('psd_loc', $loc)
                                            ->where('psd_wh', $wrh)
                                            ->where('psd_level', $level)
                                            ->where('psd_bin', $bin)
                                            ->first();
                                        if ($picklistshoppingdetail) {
                                            $picklistshoppingdetail->psd_qty_picked = $qty;
                                            $picklistshoppingdetail->psd_qty_topick = $det['qtytopick'] ?? 0;
                                            $picklistshoppingdetail->psd_qty_kemasan = $det['qtykem'] ?? 0;
                                            $picklistshoppingdetail->save();
                                        } else {
                                            $shoppingdetail = new PicklistShoppingDetail();
                                            $shoppingdetail->ps_id = $shopping->id;
                                            $shoppingdetail->psd_nbr = $wonbr;
                                            $shoppingdetail->psd_part = $wodpart;
                                            $shoppingdetail->psd_lot = $lot;
                                            $shoppingdetail->psd_site = $site;
                                            $shoppingdetail->psd_loc = $oldloc;
                                            $shoppingdetail->psd_wh = $wrh;
                                            $shoppingdetail->psd_level = $level;
                                            $shoppingdetail->psd_bin = $bin;
                                            $shoppingdetail->psd_status = "shopping";
                                            $shoppingdetail->psd_approver = $approver;
                                            $shoppingdetail->psd_qty_req = $det['qtyreq'] ?? 0;
                                            $shoppingdetail->psd_qty_picked = $qty;
                                            $shoppingdetail->psd_qty_topick = $det['qtytopick'] ?? 0;
                                            $shoppingdetail->psd_qty_kemasan = $det['qtykem'] ?? 0;
                                            $shoppingdetail->save();
                                        }
                                    }

                                    $newTransactionHistory = new TransactionHistory();
                                    $newTransactionHistory->tr_nbr = $wonbr;
                                    $newTransactionHistory->tr_order = $wonbr;
                                    $newTransactionHistory->tr_program = 'Picklist Module';
                                    $newTransactionHistory->tr_activity = 'Shopping';
                                    $newTransactionHistory->tr_user =  Auth::user()->username  ?? '';
                                    // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                                    $newTransactionHistory->tr_part = $wodpart ?? '';
                                    $newTransactionHistory->tr_uom =  '';
                                    $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                                    $newTransactionHistory->tr_lot =  $lot ?? '';
                                    $newTransactionHistory->tr_qty =  $qtypick ?? '';
                                    $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                                    $newTransactionHistory->tr_reference =  '';
                                    $newTransactionHistory->tr_site =  $site ?? '';
                                    $newTransactionHistory->tr_location = $loc ?? '';
                                    $newTransactionHistory->tr_warehouse =  $wrh ?? '';
                                    $newTransactionHistory->tr_level = $level ?? '';
                                    $newTransactionHistory->tr_bin =  $bin ?? '';
                                    $newTransactionHistory->tr_remark = '';
                                    $newTransactionHistory->save();
                                }
                                // else {
                                //     Log::channel('Picklist')->info("Update Qty Pick Failed for Picklist WO : " . $wonbr . " Part : " . $wodpart);
                                //     return response()->json([
                                //         'Status' => 'Error',
                                //         'Message' => "Update Qty Pick Failed for Picklist WO : " . $wonbr . " Part : " . $wodpart
                                //     ], 422);
                                // }
                            }
                            // else {
                            //     Log::channel('Picklist')->info("Update Qty Pick Failed for Picklist WO : " . $wonbr . " Part : " . $wodpart);
                            //     return response()->json([
                            //         'Status' => 'Error',
                            //         'Message' => "Update Qty Pick Failed for Picklist WO : " . $wonbr . " Part : " . $wodpart
                            //     ], 422);
                            // }
                        }
                    }
                }
            }
            // DB::rollBack();
            // dd('stop');
            DB::commit();





            // $hasil = (new WSAServices())->wsaUpdateQtyPick($picknbr, $qtypick, $wonbr, $wodpart, $site, $loc, $lot, $wrh, $level, $bin);
            // if ($hasil == 'false') {
            //     Log::channel('Picklist')->info("Update Qty Pick Failed for Picklist : " . $picknbr . " WO : " . $wonbr . " Part : " . $wodpart);
            //     return response()->json([
            //         'Status' => 'Error',
            //         'Message' => "Update Qty Pick Failed for Picklist : " . $picknbr . " WO : " . $wonbr . " Part : " . $wodpart
            //     ], 422);
            // }

            // }






            return response()->json([
                'Status' => 'Success',
                'Message' => "Update Qty Pick Success"
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            log::info($e->getMessage());
            return response()->json([
                'Status' => 'Error',
                'Message' => $e->getMessage()
            ], 422);
        }
    }
    public function wsaUpdateStatusPick(Request $req)
    {
        //$data = $req->all();
        // $picknbr = $req->input('picknbr');
        DB::beginTransaction();
        try {
            $id = $req->input('id');
            $status = $req->input('status');

            // $status = $req->input('status');
            $data = $req->input('data');

            $approver = $req->input('approver') ?? '';
            $lot = $data['lot'] ?? '';
            $part = $data['wodpart'] ?? '';
            $qty = $data['qtypick'] ?? '';
            $site = $data['site'] ?? '2100';
            $loc = $data['loc'] ?? '';
            $psid = $data['idps'];
            // $wrh = $data['wrh'] ?? '';
            // $level = $data['level'] ?? '';
            // $bin = $data['bin'] ?? '';
            $wonbr = $req->input('wonbr');
            $wrh = $req->input('warehouse') ?? '';
            $level = $req->input('level') ?? '';
            $bin = $req->input('bin') ?? '';
            // log::info($wonbr . ' ' . $id . ' ' . $part . ' ' . $lot . ' ' . $wrh . ' ' . $level . ' ' . $bin . ' ' . $status);
            // dd('stop');
            // $locto = $data['loc'];
            // log::info($data);
            // dd('stop');
            $picklist = picklistShopping::with('getPicklistShoppingDetail')
                ->where('id', $psid)
                // ->where('ps_number', $wonbr)
                // ->where('ps_wo_lot', $id)
                // ->where('ps_part', $part)
                // ->where('ps_lot', $lot)
                // ->where('ps_warehouse', $wrh)
                // ->where('ps_level', $level)
                // ->where('ps_bin', $bin)
                // ->where('ps_status', 'shopping')
                ->first();
            
            // dump($picklist);
            // log::info($picklist);
            if ($picklist) {
                $newTransactionHistory = new TransactionHistory();
                $newTransactionHistory->tr_nbr = $wonbr;
                $newTransactionHistory->tr_order = $wonbr;
                $newTransactionHistory->tr_program = 'Picklist Module';
                $newTransactionHistory->tr_activity = $status == 'PICK' ? 'Reject' : 'Approval';
                $newTransactionHistory->tr_user =  Auth::user()->username  ?? '';
                // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                $newTransactionHistory->tr_part = $part ?? '';
                $newTransactionHistory->tr_uom =  '';
                $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                $newTransactionHistory->tr_lot =  $lot ?? '';
                $newTransactionHistory->tr_qty =  $qty ?? '';
                $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                $newTransactionHistory->tr_reference =  '';
                $newTransactionHistory->tr_site =  $site ?? '';
                $newTransactionHistory->tr_location = $loc ?? '';
                $newTransactionHistory->tr_warehouse =  $wrh ?? '';
                $newTransactionHistory->tr_level = $level ?? '';
                $newTransactionHistory->tr_bin =  $bin ?? '';
                $newTransactionHistory->tr_remark = '';
                $newTransactionHistory->save();

                if ($status == 'PICK') {
                    $xxinvdet = xxinvDet::where('xxinv_part', $part)
                        ->where('xxinv_site', $site)
                        ->where('xxinv_lot', $lot)
                        ->where('xxinv_wrh', $wrh)
                        ->where('xxinv_level', $level)
                        ->where('xxinv_bin', $bin)
                        ->first();
                    if ($xxinvdet) {

                        $xxinvdet->xxinv_qty_pick = $xxinvdet->xxinv_qty_pick - $qty;
                        $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh + $qty;
                        $xxinvdet->save();
                    } else {
                        DB::rollBack();
                        log::info("Update Qty Pick Failed for Picklist Item: " . $part . " Lot: " . $lot . " Warehouse: " . $wrh . " Level: " . $level . " Bin: " . $bin . 'site ' . $site);
                        return response()->json([
                            'Status' => 'Error',
                            'Message' => "Update Qty Pick Failed for Picklist Item: " . $part . " Lot: " . $lot . " Warehouse: " . $wrh . " Level: " . $level . " Bin: " . $bin
                        ], 422);
                    }
                    $picklist->getPicklistShoppingDetail()->delete();
                    $picklist->delete();
                } else {
                    $picklist->ps_status = $status;
                    $picklist->save();
                }
                // log::info('Picklist found: ' . $picklist->ps_number);




                DB::commit();
                return response()->json([
                    'Status' => 'Success',
                    'Message' => "Update Status Pick Success for Picklist Item: " . $part
                ], 200);
            } else {
                DB::rollBack();
                log::info("Update2 Qty Pick Failed for Picklist Item: " . $part);
                return response()->json([
                    'Status' => 'Error',
                    'Message' => "Update Qty Pick Failed for Picklist Item: " . $part
                ], 422);
            }
        } catch (Exception $e) {
            DB::rollBack();
            log::info($e->getMessage());
            return response()->json([
                'Status' => 'Error',
                'Message' => $e->getMessage()
            ], 422);
        }
    }

    // public function getPicklistDetAppr(Request $req)

    // {
    //     $statusreq = $req->status;
    //     $user = $req->player;
    //     $status = str_replace('_', ' ', $statusreq);
    //     $wonbr = $req->wonbr;
    //     $site = $req->site;
    //     $lot = $req->lot;
    //     // $user = $req->player;

    //     // $hasil = (new WSAServices())->wsaGetPickDetail($status);
    //     $hasil = (new WSAServices())->wsaGetPickDetail($status, $wonbr, $site, $lot);
    //     // $hasil = (new WSAServices())->wsaGetPickDetail($status);

    //     $currentPick = '';
    //     $currentWo = '';
    //     $detail = [];
    //     $master = [];
    //     $wonbr = [];
    //     $wonbrstring = '';
    //     if ($hasil[0] == 'false') {
    //         return response()->json([
    //             'Status' => 'Error',
    //             'Message' => "Data Not Found."
    //         ], 422);
    //     } else {
    //         $listData = $hasil[1];
    //     }

    //     foreach ($listData as $key => $value) {


    //         $wonbrstring = (string)$value->t_wo_nbr;

    //         if (strlen($wonbrstring) == 0) {
    //             $wonbrstring = 'manual';
    //             $checkpicklistshopping = PicklistShopping::where('ps_number', (string)$value->t_pick_nbr)
    //                 ->where('ps_part', (string)$value->t_wod_part)
    //                 ->where('ps_lot', (string)$value->t_lot)
    //                 ->where('ps_status', 'shopping')
    //                 ->where('ps_approver', $req->player)
    //                 ->first();
    //             if ($checkpicklistshopping) {
    //                 if ($currentPick != (string)$value->t_pick_nbr) {
    //                     $wonbrstring = 'manual';
    //                     $currentWo = '';

    //                     $detail = [];
    //                     $wonbr = [];
    //                     $currentPick = (string)$value->t_pick_nbr;

    //                     if ($currentWo != $wonbrstring) {
    //                         $currentWo = $wonbrstring;


    //                         $detail[] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,


    //                         ];

    //                         $wonbr[$currentWo] = [
    //                             'wonbrnbr' => $wonbrstring,
    //                             'wopart' => '',
    //                             'detail' => $detail
    //                         ];

    //                         $master[$currentPick] = [
    //                             'picknbr' => (string)$value->t_pick_nbr,
    //                             'site' => (string)$value->t_site,
    //                             'status' => (string)$value->t_status,

    //                             'wonbr' => $wonbr,
    //                         ];
    //                     } else {
    //                         $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];
    //                     }
    //                 } else {
    //                     $wonbrstring = 'manual';
    //                     if ($currentWo != $wonbrstring) {
    //                         $currentWo = $wonbrstring;

    //                         $detail[] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];
    //                         $wonbr[$currentWo] = [
    //                             'wonbrnbr' => $currentWo,
    //                             'wopart' => '',
    //                             'woid' => '',
    //                             'detail' => $detail
    //                         ];
    //                         $master[$currentPick] = [
    //                             'picknbr' => (string)$value->t_pick_nbr,
    //                             'site' => (string)$value->t_site,
    //                             'status' => (string)$value->t_status,

    //                             'wonbr' => $wonbr
    //                         ];
    //                     } else {
    //                         $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];
    //                     }
    //                 }
    //             }
    //         } else {
    //             // $checkpicklistshopping = PicklistShopping::where('ps_number', (string)$value->t_pick_nbr)
    //             //     ->where('ps_status', 'shopping')
    //             //     ->where('ps_approver', $req->player)
    //             //     ->first();
    //             $checkpicklistshopping = PicklistShopping::where('ps_number', (string)$value->t_pick_nbr)
    //                 ->where('ps_part', (string)$value->t_wod_part)
    //                 ->where('ps_lot', (string)$value->t_lot)
    //                 ->where('ps_status', 'shopping')
    //                 ->where('ps_approver', $req->player)
    //                 ->first();
    //             if ($checkpicklistshopping) {
    //                 if ($currentPick != (string)$value->t_pick_nbr) {

    //                     $currentWo = '';
    //                     $detail = [];
    //                     $wonbr = [];
    //                     $currentPick = (string)$value->t_pick_nbr;

    //                     if ($currentWo != (string)$value->t_wo_nbr) {
    //                         $currentWo = (string)$value->t_wo_nbr;

    //                         $detail[] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];
    //                         $wonbr[$currentWo] = [
    //                             'wonbrnbr' => (string)$value->t_wo_nbr,
    //                             'wopart' => (string)$value->t_wo_part,
    //                             'woid' => (string)$value->t_wo_id,
    //                             'detail' => $detail
    //                         ];
    //                         $master[$currentPick] = [
    //                             'picknbr' => (string)$value->t_pick_nbr,
    //                             'site' => (string)$value->t_site,
    //                             'status' => (string)$value->t_status,

    //                             'wonbr' => $wonbr
    //                         ];
    //                     } else {
    //                         $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];
    //                     }
    //                 } else {
    //                     if ($currentWo != (string)$value->t_wo_nbr) {

    //                         $currentWo = (string)$value->t_wo_nbr;

    //                         $wonbr = [];
    //                         $detail = [];

    //                         $detail[] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc

    //                         ];

    //                         // $wonbr[$currentWo] = [
    //                         //     'wonbrnbr' => (string)$value->t_wo_nbr,
    //                         //     'wopart' => (string)$value->t_wo_part,
    //                         //     'detail' => $detail
    //                         // ];

    //                         $master[$currentPick]['wonbr'][$currentWo] = [
    //                             'wonbrnbr' => (string)$value->t_wo_nbr,
    //                             'wopart' => (string)$value->t_wo_part,
    //                             'detail' => $detail
    //                         ];
    //                     } else {

    //                         $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
    //                             'wodpart' => (string)$value->t_wod_part,
    //                             'qtyreq' => (string)$value->t_qty_req,
    //                             'qtypick' => (string)$value->t_qty_pick,
    //                             'qtytopick' => (string)$value->t_qty_pick,
    //                             'qtykemasan' => (string)$value->t_qty_kemasan,
    //                             'lot' => (string)$value->t_lot,
    //                             'id' => (string)$value->t_wo_id,
    //                             'wrh' => (string)$value->t_wrh,
    //                             'level' => (string)$value->t_level,
    //                             'bin' => (string)$value->t_bin,
    //                             'dd' => (string)$value->t_duedate,
    //                             'od' => (string)$value->t_orddate,
    //                             'rd' => (string)$value->t_reldate,
    //                             'ref' => (string)$value->t_ref,
    //                             'um' => (string)$value->t_um,
    //                             'qtyoh' => (string)$value->t_qty_oh,
    //                             'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
    //                             'edfuc' => (string)$value->t_ed_fuc,
    //                             'qtyshp' => (string)$value->t_qty_shp,
    //                             'qtywip' => (string)$value->t_qty_wip,
    //                             'loc' => (string)$value->t_loc
    //                         ];
    //                         // dd($master[$currentPick]['wonbr'][$currentWo]['detail'],$hasil[1],$currentWo);
    //                     }
    //                 }
    //             }
    //         }
    //     }


    //     return response()->json(
    //         [
    //             'DataWSA' => $master
    //         ],
    //         200
    //     );



    //     return GeneralResources::collection($data);
    // }

    public function getPicklistDetAppr(Request $req)
    {
        $statusreq = $req->status;
        // $wonbr = $req->wonbr ?? '';
        $site = $req->site ?? '';
        $batch = $req->lot ?? '';
        $part = $req->part ?? '';
        if ($batch == 'null') {
            $batch = '';
        }

        // $user = $req->player;
        $status = str_replace('_', ' ', $statusreq);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status, $wonbr, $site, $lot);
        $currentPick = '';
        $currentItem = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $wonbrarray = [];
        $wonbrstring = '';
        // if ($hasil[0] == 'false') {
        //     return response()->json([
        //         'Status' => 'Error',
        //         'Message' => "Data Not Found."
        //     ], 422);
        // } else {
        //     $listData = $hasil[1];
        // }    

        $checkpicklistshoppingnew = PicklistShopping::with('getPicklistShoppingDetail');
        $checkpicklistshoppingnew->where('ps_status', $statusreq);
        if ($status == 'shopping') {
            $checkpicklistshoppingnew->where('ps_approver', $req->player);
        }

        $checkpicklistshoppingnew->when($part != '', fn($query) => $query->where('ps_wo_part', 'like', "%{$part}%"));
        $checkpicklistshoppingnew->when($batch != '', fn($query) => $query->where('ps_wo_batch', 'like', "%{$batch}%"));
        $checkpicklistshopping = $checkpicklistshoppingnew->get();
        // dd($checkpicklistshopping, $req->all(),$wonbr,$statusreq);
        // dump($checkpicklistshopping);
        
        // dd($checkpicklistshopping);
        if ($checkpicklistshopping) {

            $currentWo = '';
            foreach ($checkpicklistshopping as $check) {
                
                $statusps = $check->ps_status;
                $wonbrps = $check->ps_number;
                $siteps = $check->ps_site ?? '2100';
                $lotps = $check->ps_wo_lot;
                // dd($status,$wonbrps,$siteps,$lotps);
                $item = (string)$check->ps_part ?? '';
                $site = '2100';
                $lot = (string)$check->ps_lot ?? '';
                $wrh = $check->ps_warehouse ?? '';
                $level = $check->ps_level ?? '';
                $bin = $check->ps_bin ?? '';
                $loc = $check->getPicklistShoppingDetail[0]->psd_loc ?? '';

                
                $xxinvdet = xxinvDet::with('itemMaster')->where('xxinv_part', $item)
                    ->where('xxinv_site', $site)
                    ->where('xxinv_lot', $lot)
                    ->where('xxinv_wrh', $wrh)
                    ->where('xxinv_level', $level)
                    ->where('xxinv_bin', $bin);
                if ($statusreq == 'Receipt') {
                    $xxinvdet->where('xxinv_loc', 'WIP');
                } else {
                    $xxinvdet->where('xxinv_loc', $loc);
                }
                

                // ->where('xxinv_qty_wrh','<>',null)
                // ->where('xxinv_qty_wrh','>',0)

                $xxinvdet = $xxinvdet->first();
                // dump($xxinvdet);


                $status = '';
                // dump($wonbrps,$lotps);
                // $hasil = (new WSAServices())->wsaGetPickDetail($status, $part, $batch);


                // if ($hasil[0] == 'false') {
                //     continue;
                //     // return response()->json([
                //     //     'Status' => 'Error',
                //     //     'Message' => "Data Not Found."
                //     // ], 422);
                // } else {
                // $listData = $hasil[1];



                // foreach ($listData as $key => $value) {

                $locationlist = [];
                if ($xxinvdet) {

                    // if (
                    //     // strtolower($xxinvdet->xxinv_loc) == strtolower($value->t_loc)
                    //     // && 
                    //     strtolower($xxinvdet->xxinv_lot) == strtolower($value->t_lot)
                    //     &&
                    //     strtolower($xxinvdet->xxinv_part) == strtolower($value->t_comp)

                    // ) {
                    // dd((string)$value->t_nbr);
                    // dump($xxinvdet);
                    if ($currentWo != (string)$check->ps_number) {
                        $detail = [];

                        $currentWo = (string)$check->ps_number;
                        $locationlist[] =  [
                            // 'id' => (string)$value->t_id ?? '',
                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                            'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                            'status' => (string)$check->ps_status ?? '',
                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                            'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',

                        ];


                        $detail[] = [
                            'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                            'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                            'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                            // (string)$value->t_qty ?? '',
                            'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                            'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                            'lot' => (string)$check->ps_lot ?? '',
                            'id' => (string)$check->ps_wo_lot ?? '',
                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                            'idps' => (string)$check->getPicklistShoppingDetail[0]->ps_id ?? '',
                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                            'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                            'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                            'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                            'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                            'um' => (string)$xxinvdet->itemMaster->im_item_um ?? '',
                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                            'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                            'edfuc' =>  (string)$xxinvdet->xxinv__chr02 ?? '',
                            'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                            'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                            'locationlist' => $locationlist
                        ];
                        // dd('a');
                        $wonbrarray[$currentWo] = [
                            'wonbrnbr' => (string)$check->ps_number,
                            'wopart' => (string)$check->ps_part,
                            'site' => (string)$check->getPicklistShoppingDetail[0]->psd_site ?? '',
                            'woid' => (string)$check->ps_wo_lot,
                            'wopart' => (string)$check->ps_wo_part,
                            'id' => (string)$check->id,
                            'detail' => $detail
                        ];
                    } else {
                        
                        $locationlist[] =  [
                            // 'id' => (string)$value->t_id ?? '',
                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                            'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                            'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                            'status' => (string)$check->ps_status ?? '',
                        ];

                        $wonbrarray[$currentWo]['detail'][] = [
                            'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                            'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                            'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                            // (string)$value->t_qty ?? '',
                            'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                            'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                            'lot' => (string)$check->ps_lot ?? '',
                            'id' => (string)$check->ps_wo_lot ?? '',
                            'idps' => (string)$check->getPicklistShoppingDetail[0]->ps_id ?? '',
                            'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                            'level' => (string)$xxinvdet->xxinv_level ?? '',
                            'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                            'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                            'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                            'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                            'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                            'um' => (string)$xxinvdet->itemMaster->im_item_um ?? '',
                            'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                            'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                            'edfuc' =>  (string)$xxinvdet->xxinv__chr02 ?? '',
                            'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                            'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                            'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                            'locationlist' => $locationlist
                        ];
                    }
                    // if ($currentWo != (string)$check->ps_number) {
                    //     $currentWo = (string)$check->ps_number;
                    //     $locationlist[] =  [
                    //         // 'id' => (string)$value->t_id ?? '',
                    //         'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                    //         'level' => (string)$xxinvdet->xxinv_level ?? '',
                    //         'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                    //         'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                    //         'status' => (string)$check->ps_status ?? '',
                    //         'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                    //         'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                    //         'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                    //         'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',

                    //     ];


                    //     $detail[] = [
                    //         'wodpart' => (string)$value->t_comp ?? '',
                    //         'qtyreq' => (string)$value->t_qty ?? '',
                    //         'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                    //         // (string)$value->t_qty ?? '',
                    //         'qtytopick' => (string)$value->t_qty_pick ?? '',
                    //         'qtykemasan' => (string)$value->t_qty_kem ?? '',
                    //         'lot' => (string)$value->t_lot ?? '',
                    //         'id' => (string)$value->t_id ?? '',
                    //         'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                    //         'level' => (string)$xxinvdet->xxinv_level ?? '',
                    //         'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                    //         'dd' => (string)$value->t_duedate ?? '',
                    //         'od' => (string)$value->t_orddate ?? '',
                    //         'rd' => (string)$value->t_reldate ?? '',
                    //         'ref' => (string)$value->t_ref ?? '',
                    //         'um' => (string)$value->t_um ?? '',
                    //         'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                    //         'qtytopickkemasan' => (string)$value->t_qty_kem ?? '',
                    //         'edfuc' => (string)$value->t_ed_fuc ?? '',
                    //         'qtyshp' => (string)$value->t_qty_shp ?? '',
                    //         'qtywip' => (string)$value->t_qty_wip ?? '',
                    //         'loc' => (string)$value->t_loc ?? '',
                    //         'locationlist' => $locationlist
                    //     ];
                    //     // dd('a');
                    //     $wonbrarray[$currentWo] = [
                    //         'wonbrnbr' => (string)$value->t_nbr,
                    //         'wopart' => (string)$value->t_part,
                    //         'site' => (string)$value->t_site ?? '',
                    //         'woid' => (string)$value->t_id,
                    //         'detail' => $detail
                    //     ];
                    // } else {
                    //     $locationlist[] =  [
                    //         // 'id' => (string)$value->t_id ?? '',
                    //         'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                    //         'level' => (string)$xxinvdet->xxinv_level ?? '',
                    //         'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                    //         'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                    //         'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                    //         'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                    //         'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                    //     ];

                    //     $wonbrarray[$currentWo]['detail'][] = [
                    //         'wodpart' => (string)$value->t_comp,
                    //         'qtyreq' => (string)$value->t_qty,
                    //         'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                    //         'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                    //         // (string)$value->t_qty ?? '',

                    //         'qtytopick' => (string)$value->t_qty_pick,
                    //         'qtykemasan' => (string)$value->t_qty_kem,
                    //         'lot' => (string)$value->t_lot,
                    //         'id' => (string)$value->t_id,
                    //         'wrh' => (string)$xxinvdet->xxinv_wrh,
                    //         'level' => (string)$xxinvdet->xxinv_level,
                    //         'bin' => (string)$xxinvdet->xxinv_bin,
                    //         'dd' => (string)$value->t_duedate,
                    //         'od' => (string)$value->t_orddate,
                    //         'rd' => (string)$value->t_reldate,
                    //         'ref' => (string)$value->t_ref,
                    //         'um' => (string)$value->t_um,
                    //         'qtyoh' => (string)$xxinvdet->xxinv_qtyoh,
                    //         'qtytopickkemasan' => (string)$value->t_qty_kem,
                    //         'edfuc' => (string)$value->t_ed_fuc,
                    //         'qtyshp' => (string)$value->t_qty_shp,
                    //         'qtywip' => (string)$value->t_qty_wip,
                    //         'loc' => (string)$value->t_loc,
                    //         'locationlist' => $locationlist
                    //     ];
                    // }
                    // }
                    // else{
                    //     dump($xxinvdet,$value);
                    // }
                }
                // }
                // }
            }
            
            if (count($wonbrarray) > 0) {


                return response()->json(
                    [
                        'DataWSA' => $wonbrarray
                    ],
                    200
                );
            } else {
                return response()->json([
                    'Status' => 'Error',
                    'Message' => "Data Not Found."
                ], 422);
            }
        } else {

            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        }



        return GeneralResources::collection($data);
    }
    public function getLocationTo(Request $req)
    {
        $data = [];

        $hasil = (new WSAServices())->wsaGetLocationPick($req->site);

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        } else {
            $listData = $hasil[1];
            foreach ($listData as $key => $value) {
                $data[] = (string)$value->t_loc;
            }
        }

        return response()->json(
            [
                'DataWSA' => $data
            ],
            200
        );
    }
    public function submitPicklistTransfer(Request $req)
    {
        // $locto = $req->loc;
        // $picknbr = $req->picknbr;
        // $status = $req->status;
        // log::info($req->all());

        $data = $req->input('data');
        $status = $req->input('status');
        $wonbr = $req->input('wonbr');
        $user = $req->input('username');
        $result = $req->input('result');


        // $lot = 
        // $picknbr = $req->input('picknbr');
        // $status = $req->input('status');
        // $locto = $req->input('loc');
        // $user = $req->input('username');
        // $wolot = $data['wolot'];
        // $lot = $data['lot'];
        // $part = $data['wodpart'];
        // $qty = $data['qtysmp'] ?? 0;
        // $site = $data['site'] ?? '';
        // $loc = $data['loc'] ?? '';
        // $wrh = $data['wrh'] ?? '';
        // $level = $data['level'] ?? '';
        // $bin = $data['bin'] ?? '';
        // $wonbr = $req->input('wonbr');
        // $locto = $req->query('loc');
        // log::info($data);
        // dd('stop');
        DB::beginTransaction();
        try {
            foreach ($data['detail'] as $key => $value) {
                foreach ($value['locationlist'] as $location) {
                    if (strtolower($location['status']) == 'yes') {
                        // log::info($location['status']);
                        // dd('stop');
                        $wolot = $data['woid'];
                        $site = $data['site'] ?? '2100';
                        $part = $value['wodpart'];
                        $lot = $value['lot'];
                        $loc = $value['loc'];
                        $qty = $value['qtypick'];
                        $wrh = $location['wrh'];
                        $level = $location['level'];
                        $bin = $location['bin'];
                        $id = $data['id'];
                        log::info($value['idps']);
                        // log::info($data['detail']);
                        // dd('stop');
                        $idps = $value['idps'];
                        $picklistreceipt = PicklistShopping::
                            where('id', $idps)
                            //  ->
                            // where('ps_number', $wonbr)
                            // ->where('ps_part', $part)
                            // ->where('ps_lot', $lot)
                            // ->where('ps_wo_lot', $wolot)
                            // ->where('ps_warehouse', $wrh)
                            // ->where('ps_level', $level)
                            // ->where('ps_bin', $bin)
                            ->first();

                        if (!$picklistreceipt) {
                            return response()->json([
                                'Status' => 'Error',
                                'Message' => "Picklist Receipt Not Found for Picklist : " . $wonbr
                            ], 422);
                        }
                        $xxinvdet = xxinvDet::where('xxinv_part', $picklistreceipt->ps_part)
                            ->where('xxinv_site', $site)
                            ->where('xxinv_lot', $picklistreceipt->ps_lot)
                            ->where('xxinv_wrh', $picklistreceipt->ps_warehouse)
                            ->where('xxinv_level', $picklistreceipt->ps_level)
                            ->where('xxinv_bin', $picklistreceipt->ps_bin)
                            ->first();

                        if (!$xxinvdet) {
                            return response()->json([
                                'Status' => 'Error',
                                'Message' => "Inventory Detail Not Found for Part : " . $part . " Lot : " . $lot
                            ], 422);
                        }

                        $picklistreceipt->ps_status = $status;
                        $picklistreceipt->save();

                        // $xxinvdet->xxinv_qty_wip = $xxinvdet->xxinv_qty_pick;
                        // $xxinvdet->xxinv_qty_pick = 0;
                        // $xxinvdet->save();
                        // $xxinvdet->xxinv_qty_shp = $xxinvdet->xxinv_qty_shp - $qty;
                        // $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh + $qty;
                        // $xxinvdet->save();

                        $newTransactionHistory = new TransactionHistory();
                        $newTransactionHistory->tr_nbr = $wonbr;
                        $newTransactionHistory->tr_order = $wonbr;
                        $newTransactionHistory->tr_program = 'Picklist Module';
                        $newTransactionHistory->tr_activity = 'Transfer';
                        $newTransactionHistory->tr_user =  Auth::user()->username ?? '';
                        // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                        $newTransactionHistory->tr_part = $part ?? '';
                        $newTransactionHistory->tr_uom =  '';
                        $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                        $newTransactionHistory->tr_lot =  $lot ?? '';
                        $newTransactionHistory->tr_qty =  $qty ?? '';
                        $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                        $newTransactionHistory->tr_reference =  '';
                        $newTransactionHistory->tr_site =  $site ?? '';
                        $newTransactionHistory->tr_location = $loc ?? '';
                        $newTransactionHistory->tr_warehouse =  $wrh ?? '';
                        $newTransactionHistory->tr_level = $level ?? '';
                        $newTransactionHistory->tr_bin =  $bin ?? '';
                        $newTransactionHistory->tr_remark = '';
                        $newTransactionHistory->save();
                    }
                }
            }

            DB::commit();
            return response()->json(
                'success',
                200
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'Status' => 'Error',
                'Message' => "Transaction Failed: " . $e->getMessage()
            ], 422);
        }



        // $hasil = (new WSAServices())->wsaUpdateStatusPick($picknbr, $status, $qty, $part, $lot);
        // if ($hasil[0] == 'false') {
        //     return response()->json([
        //         'Status' => 'Error',
        //         'Message' => "Update Qty Pick Failed for Picklist : " . $picknbr
        //     ], 422);
        // } else {

        // }
    }

    public function submitPicklistReceipt(Request $req)
    {

        // $data = $req->data;
        // $picknbr = $req->picknbr;
        // $status = $req->status;

        $status = $req->input('status');
        $data = $req->input('data');
        $site = $data['site'] ?? '2100';
        $woid = $data['woid'] ?? '';
        $wopart = $data['wopart'] ?? '';
        $user = $req->input('username');
        // $loc = $data['loc'] ?? '';
        $wonbr = $req->input('wonbr');
        $loc = '';
        $id = [];
        $statusupdatewip = false;

        // dd('stop');
        DB::beginTransaction();
        try {
            if ($status == 'Receipt') {
                foreach ($data['detail'] as $key => $value) {
                    foreach ($value['locationlist'] as $location) {
                        $loc = $location['loc'] ?? '';
                        if (strtolower($location['status']) == 'yes') {
                            $part = $value['wodpart'];
                            $lot = $value['lot'];
                            $wrh = $location['wrh'];
                            $level = $location['level'];
                            $bin = $location['bin'];
                            $qtypick = $location['qtyloc'];
                            // $id = $data['id'];
                            // $id = [];
                            $idps = $value['idps'];
                            // log::info($value);
                            

                            $picklist = PicklistShopping::
                                where('id', $idps)
                                //  ->
                                // where('ps_number', $wonbr)
                                // ->where('ps_part', $part)
                                // ->where('ps_lot', $lot)
                                // ->where('ps_wo_lot', $woid)
                                // ->where('ps_warehouse', $wrh)
                                // ->where('ps_level', $level)
                                // ->where('ps_bin', $bin)
                                ->first();
                            // log::info($picklist);
                            if (!$picklist) {
                                return response()->json([
                                    'Status' => 'Error',
                                    'Message' => "Receipt Picklist Failed for Picklist : " . $wonbr
                                ], 422);
                            } else {
                                $picklist->ps_status = $status;
                                $picklist->save();

                                $xxinvdet = xxinvDet::where('xxinv_part', $picklist->ps_part)
                                    ->where('xxinv_site', $site)
                                    ->where('xxinv_loc', $loc)
                                    ->where('xxinv_lot', $picklist->ps_lot)
                                    ->where('xxinv_wrh', $picklist->ps_warehouse)
                                    ->where('xxinv_level', $picklist->ps_level)
                                    ->where('xxinv_bin', $picklist->ps_bin)
                                    ->first();

                                if ($xxinvdet->xxinv_loc == 'WIP') {
                                    $qtyreq = $value['qtyreq'];
                                    $qtytopick = $value['qtytopick'];

                                    if ($qtypick < $qtyreq) {

                                        $qtynegative = $qtyreq - $xxinvdet->xxinv_qty_pick;
                                        $xxinvdet->xxinv_qty_wip = $xxinvdet->xxinv_qty_wip + $qtyreq;
                                        $xxinvdet->xxinv_qty_pick = 0;
                                        $xxinvdet->xxinv_qtyoh = $xxinvdet->xxinv_qtyoh + $qtytopick;
                                        $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh + ($qtytopick - $qtynegative);
                                        $xxinvdet->save();
                                        
                                        $xxinvdetblt = xxinvDet::where('xxinv_part', $picklist->ps_part)
                                            ->where('xxinv_site', $site)
                                            ->where('xxinv_loc', '<>', 'WIP')
                                            ->where('xxinv_lot', $picklist->ps_lot)
                                            ->where('xxinv_wrh', $picklist->ps_warehouse)
                                            ->where('xxinv_qtyoh', '>', 0)
                                            ->first();

                                        if ($xxinvdetblt) {
                                            $xxinvdetblt->xxinv_qty_wip = $xxinvdetblt->xxinv_qty_wip - $qtytopick;

                                            $xxinvdetblt->save();
                                        } else {
                                            DB::rollBack();
                                            log::info('no blt data for picklist id : ' . $picklist->id);
                                            return response()->json([
                                                'Status' => 'Error',
                                                'Message' => "Receipt Picklist Failed for Picklist : " . $wonbr
                                            ], 422);
                                        }
                                    } else {
                                        $xxinvdet->xxinv_qty_wip = $xxinvdet->xxinv_qty_wip + $qtyreq;
                                        $qtypicksisa = $xxinvdet->xxinv_qty_pick - $qtyreq;
                                        $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh +  $qtypicksisa;
                                        $xxinvdet->xxinv_qty_pick = 0;
                                        $xxinvdet->save();
                                        $statusupdatewip = true;
                                    }

                                    $newTransactionHistory = new TransactionHistory();
                                    $newTransactionHistory->tr_nbr = $wonbr;
                                    $newTransactionHistory->tr_order = $wonbr;
                                    $newTransactionHistory->tr_program = 'Picklist Module';
                                    $newTransactionHistory->tr_activity = 'Receipt';
                                    $newTransactionHistory->tr_user =  Auth::user()->username ?? '';
                                    // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                                    $newTransactionHistory->tr_part = $xxinvdet->xxinv_part ?? '';
                                    $newTransactionHistory->tr_uom =  '';
                                    $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                                    $newTransactionHistory->tr_lot =  $xxinvdet->xxinv_lot ?? '';
                                    $newTransactionHistory->tr_qty =  $qtyreq ?? '';
                                    $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                                    $newTransactionHistory->tr_reference =  '';
                                    $newTransactionHistory->tr_site =  $site ?? '';
                                    $newTransactionHistory->tr_location = $xxinvdet->xxinv_loc ?? '';
                                    $newTransactionHistory->tr_warehouse =  $xxinvdet->xxinv_wrh ?? '';
                                    $newTransactionHistory->tr_level = $xxinvdet->xxinv_level ?? '';
                                    $newTransactionHistory->tr_bin =  $xxinvdet->xxinv_bin ?? '';
                                    $newTransactionHistory->tr_remark = '';
                                    $newTransactionHistory->save();
                                } else {
                                    array_push($id, $xxinvdet->id);
                                    $xxinvdet->xxinv_qty_wip = $xxinvdet->xxinv_qty_wip + $xxinvdet->xxinv_qty_pick;
                                    // $xxinvdet->xxinv_qty_pick = 0;
                                    $xxinvdet->save();
                                   
                                    $newTransactionHistory = new TransactionHistory();
                                    $newTransactionHistory->tr_nbr = $wonbr;
                                    $newTransactionHistory->tr_order = $wonbr;
                                    $newTransactionHistory->tr_program = 'Picklist Module';
                                    $newTransactionHistory->tr_activity = 'Receipt';
                                    $newTransactionHistory->tr_user =  Auth::user()->username ?? '';
                                    // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                                    $newTransactionHistory->tr_part = $xxinvdet->xxinv_part ?? '';
                                    $newTransactionHistory->tr_uom =  '';
                                    $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                                    $newTransactionHistory->tr_lot =  $xxinvdet->xxinv_lot ?? '';
                                    $newTransactionHistory->tr_qty =  $xxinvdet->xxinv_qty_pick ?? '';
                                    $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                                    $newTransactionHistory->tr_reference =  '';
                                    $newTransactionHistory->tr_site =  $site ?? '';
                                    $newTransactionHistory->tr_location = $xxinvdet->xxinv_loc ?? '';
                                    $newTransactionHistory->tr_warehouse =  $xxinvdet->xxinv_wrh ?? '';
                                    $newTransactionHistory->tr_level = $xxinvdet->xxinv_level ?? '';
                                    $newTransactionHistory->tr_bin =  $xxinvdet->xxinv_bin ?? '';
                                    $newTransactionHistory->tr_remark = '';
                                    $newTransactionHistory->save();
                                }
                            }
                        }
                    }
                }
                $qtytotal = 0;
                $currentpart = '';
                
                foreach ($id as $idone) {

                    $xxinvdetcheck = xxinvDet::where('id', $idone)->first();
                //     $xxinvdetcheck2 = xxinvDet::where('id', 11935)->first();
                //     // DB::rollBack();
                //     log::info($xxinvdetcheck);
                //     log::info($xxinvdetcheck2);
                // DB::rollBack();
                // dd('stop');
                    
                    if ($xxinvdetcheck->xxinv_qty_wip > 0) {
                        if ($currentpart != $xxinvdetcheck->xxinv_part || $currentpart == '') {
                            $currentpart = $xxinvdetcheck->xxinv_part;
                            $qtytotal = $xxinvdetcheck->xxinv__dec02;
                        }
                        $partcheck = $xxinvdetcheck->xxinv_part;
                        $lotcheck = $xxinvdetcheck->xxinv_lot;
                        $sitecheck = $xxinvdetcheck->xxinv_site;
                        $warehousecheck = $xxinvdetcheck->xxinv_wrh;
                        $qtyinput = 0;
                        $qtysisacheck = 0;

                        if ($qtytotal > $xxinvdetcheck->xxinv_qty_wip) {

                            $qtyinput = $xxinvdetcheck->xxinv_qty_wip;
                            $qtysisacheck = 0;
                            $qtytotal = $qtytotal - $xxinvdetcheck->xxinv_qty_wip;
                        } else {
                            $qtyinput = $qtytotal;
                            $qtysisacheck = $xxinvdetcheck->xxinv_qty_wip - $qtytotal;
                            $qtytotal = 0;
                        }
                        // if($partcheck == "NABICA"){
                        //     log::info($qtyinput);
                        //     DB::rollBack();
                        //     dd('stop');
                        // }

                        $xxinvdetwipcheck =
                            xxinvDet::where('xxinv_part', $partcheck)
                            ->where('xxinv_lot', $lotcheck)
                            ->where('xxinv_site', $sitecheck)
                            ->where('xxinv_loc', 'WIP')
                            ->where('xxinv_wrh', $warehousecheck)
                            ->first();
                        if (!$xxinvdetwipcheck) {
                            $newxxinvwip = new xxinvDet();
                            $newxxinvwip->xxinv_domain = $xxinvdetcheck->xxinv_domain;
                            $newxxinvwip->xxinv_part = $xxinvdetcheck->xxinv_part;
                            $newxxinvwip->xxinv_loc = 'WIP';
                            $newxxinvwip->xxinv_site = '2100';
                            $newxxinvwip->xxinv_lot = $xxinvdetcheck->xxinv_lot;
                            $newxxinvwip->xxinv_bin = $xxinvdetcheck->xxinv_bin;
                            $newxxinvwip->xxinv_level = $xxinvdetcheck->xxinv_level;
                            $newxxinvwip->xxinv_qty_wrh = $qtysisacheck;
                            $newxxinvwip->xxinv_wrh = $xxinvdetcheck->xxinv_wrh;
                            $newxxinvwip->xxinv_qtyoh = $xxinvdetcheck->xxinv_qty_wip;
                           
                                $newxxinvwip->xxinv_qty_wip = $newxxinvwip->xxinv_qty_wip + $qtyinput;
                            
                            

                            $newxxinvwip->save();

                            $xxinvdetcheck->xxinv_qtyoh = $xxinvdetcheck->xxinv_qtyoh - $xxinvdetcheck->xxinv_qty_pick;
                            // $xxinvdetcheck->xxinv_qty_wrh = $xxinvdetcheck->xxinv_qty_wrh - $xxinvdetcheck->xxinv_qty_pick;
                            $xxinvdetcheck->xxinv_qty_pick = 0;
                            // $xxinvdetcheck->xxinv_qty_wip = $xxinvdetcheck->xxinv__dec02;
                            $xxinvdetcheck->xxinv_qty_wip = 0;
                            // $xxinvdetcheck->xxinv_qty_wrh = $xxinvdetcheck->xxinv_qty_wrh - $qtyinput;
                            $xxinvdetcheck->xxinv__dec02 = 0;
                            $xxinvdetcheck->save();

                            // $newTransactionHistory = new TransactionHistory();
                            // $newTransactionHistory->tr_nbr = $wonbr;
                            // $newTransactionHistory->tr_order = $wonbr;
                            // $newTransactionHistory->tr_program = 'Picklist Module';
                            // $newTransactionHistory->tr_activity = 'Receipt';
                            // $newTransactionHistory->tr_user =  $user ?? '';
                            // // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                            // $newTransactionHistory->tr_part = $xxinvdetcheck->xxinv_part ?? '';
                            // $newTransactionHistory->tr_uom =  '';
                            // $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                            // $newTransactionHistory->tr_lot =  $xxinvdetcheck->xxinv_lot ?? '';
                            // $newTransactionHistory->tr_qty =  -$xxinvdetcheck->xxinv_qty_pick ?? '';
                            // $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                            // $newTransactionHistory->tr_reference =  '';
                            // $newTransactionHistory->tr_site =  $site ?? '';
                            // $newTransactionHistory->tr_location = $xxinvdetcheck->xxinv_loc ?? '';
                            // $newTransactionHistory->tr_warehouse =  $xxinvdetcheck->xxinv_wrh ?? '';
                            // $newTransactionHistory->tr_level = $xxinvdetcheck->xxinv_level ?? '';
                            // $newTransactionHistory->tr_bin =  $xxinvdetcheck->xxinv_bin ?? '';
                            // $newTransactionHistory->tr_remark = '';
                            // $newTransactionHistory->save();
                        } else {
                            $xxinvdetwipcheck->xxinv_qtyoh = $xxinvdetwipcheck->xxinv_qtyoh + $xxinvdetcheck->xxinv_qty_wip;
                            $xxinvdetwipcheck->xxinv_qty_wrh = $xxinvdetwipcheck->xxinv_qty_wrh + $qtysisacheck;
                             if($statusupdatewip === false){
                                $xxinvdetwipcheck->xxinv_qty_wip = $xxinvdetwipcheck->xxinv_qty_wip +  $qtyinput;
                             }
                            $xxinvdetwipcheck->save();





                            $xxinvdetcheck->xxinv_qtyoh = $xxinvdetcheck->xxinv_qtyoh - $xxinvdetcheck->xxinv_qty_pick;

                            // $xxinvdetcheck->xxinv_qty_wrh = $xxinvdetcheck->xxinv_qty_wrh - $xxinvdetcheck->xxinv_qty_pick;
                            $xxinvdetcheck->xxinv_qty_pick = 0;
                            // $xxinvdetcheck->xxinv_qty_wip = $xxinvdetcheck->xxinv__dec02;
                            $xxinvdetcheck->xxinv_qty_wip = 0;
                            $xxinvdetcheck->xxinv__dec02 = 0;
                            $xxinvdetcheck->save();
                            // log::info($xxinvdetcheck->xxinv_qtyoh);
                            // log::info($xxinvdetcheck->xxinv_qty_wrh);
                            // $newTransactionHistory = new TransactionHistory();
                            // $newTransactionHistory->tr_nbr = $wonbr;
                            // $newTransactionHistory->tr_order = $wonbr;
                            // $newTransactionHistory->tr_program = 'Picklist Module';
                            // $newTransactionHistory->tr_activity = 'Receipt';
                            // $newTransactionHistory->tr_user =  $user ?? '';
                            // // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                            // $newTransactionHistory->tr_part = $xxinvdetcheck->xxinv_part ?? '';
                            // $newTransactionHistory->tr_uom =  '';
                            // $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                            // $newTransactionHistory->tr_lot =  $xxinvdetcheck->xxinv_lot ?? '';
                            // $newTransactionHistory->tr_qty =  -$xxinvdetcheck->xxinv_qty_pick ?? '';
                            // $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                            // $newTransactionHistory->tr_reference =  '';
                            // $newTransactionHistory->tr_site =  $site ?? '';
                            // $newTransactionHistory->tr_location = $xxinvdetcheck->xxinv_loc ?? '';
                            // $newTransactionHistory->tr_warehouse =  $xxinvdetcheck->xxinv_wrh ?? '';
                            // $newTransactionHistory->tr_level = $xxinvdetcheck->xxinv_level ?? '';
                            // $newTransactionHistory->tr_bin =  $xxinvdetcheck->xxinv_bin ?? '';
                            // $newTransactionHistory->tr_remark = '';
                            // $newTransactionHistory->save();
                        }
                    }
                }
            } else if ($status == 'Deny') {

                $statusnew = 'PICK';
                //return to previous status
                // $status = 'Approve';
                // $hasil = (new WSAServices())->wsaUpdateStatusPick( $statusnew, $qty, $part, $lot);
                // if ($hasil[0] == 'false') {
                //     return response()->json([
                //         'Status' => 'Error',
                //         'Message' => "Deny Picklist Failed for Picklist : " . $picknbr
                //     ], 422);
                // }
                foreach ($data['detail'] as $key => $value) {
                    $loc = $value['loc'];
                    foreach ($value['locationlist'] as $location) {
                        if (strtolower($location['status']) == 'yes') {
                            $part = $value['wodpart'];
                            $lot = $value['lot'];
                            $wrh = $location['wrh'];
                            $level = $location['level'];
                            $bin = $location['bin'];
                            $qtypick = $location['qtyloc'];
                            $id = $data['id'];
                            $idps = $value['idps'];
                            // log::info($value['idps']);
                            // dd('stop');
                            $picklist = PicklistShopping::
                                where('id', $idps)
                                // where('ps_number', $wonbr)
                                // ->where('ps_part', $part)
                                // ->where('ps_lot', $lot)
                                // ->where('ps_warehouse', $wrh)
                                // ->where('ps_level', $level)
                                // ->where('ps_bin', $bin)
                                ->first();

                            if (!$picklist) {
                                return response()->json([
                                    'Status' => 'Error',
                                    'Message' => "Receipt Picklist Failed for Picklist : " . $wonbr
                                ], 422);
                            } else {
                                $picklist->ps_status = $statusnew;

                                $picklist->save();

                                $xxinvdet = xxinvDet::where('xxinv_part', $picklist->ps_part)
                                    ->where('xxinv_site', $site)
                                    ->where('xxinv_loc', $loc)
                                    ->where('xxinv_lot', $picklist->ps_lot)
                                    ->where('xxinv_wrh', $picklist->ps_warehouse)
                                    ->where('xxinv_level', $picklist->ps_level)
                                    ->where('xxinv_bin', $picklist->ps_bin)
                                    ->first();
                                $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh + $xxinvdet->xxinv_qty_pick;
                                $xxinvdet->xxinv_qty_pick = 0;
                                $xxinvdet->xxinv__dec02 = 0;
                                $xxinvdet->save();

                                // dd('stop');
                                $newTransactionHistory = new TransactionHistory();
                                $newTransactionHistory->tr_nbr = $wonbr;
                                $newTransactionHistory->tr_order = $wonbr;
                                $newTransactionHistory->tr_program = 'Picklist Module';
                                $newTransactionHistory->tr_activity = 'Deny Receipt';
                                $newTransactionHistory->tr_user =  Auth::user()->username ?? '';
                                // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                                $newTransactionHistory->tr_part = $part ?? '';
                                $newTransactionHistory->tr_uom =  '';
                                $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                                $newTransactionHistory->tr_lot =  $lot ?? '';
                                $newTransactionHistory->tr_qty =  $qty ?? '';
                                $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                                $newTransactionHistory->tr_reference =  '';
                                $newTransactionHistory->tr_site =  $site ?? '';
                                $newTransactionHistory->tr_location = $loc ?? '';
                                $newTransactionHistory->tr_warehouse =  $wrh ?? '';
                                $newTransactionHistory->tr_level = $level ?? '';
                                $newTransactionHistory->tr_bin =  $bin ?? '';
                                $newTransactionHistory->tr_remark = '';
                                $newTransactionHistory->save();
                            }
                        }
                    }
                }
            }
            // DB::rollBack();
            // dd('stop');
            // $xxinvdetcek =  xxinvDet::where('xxinv_part', $partcheck)
            //                 ->where('xxinv_lot', $lotcheck)
            //                 ->where('xxinv_site', $sitecheck)
            //                 ->where('xxinv_loc', 'WIP')
            //                 ->where('xxinv_wrh', $warehousecheck)
            //                 ->first();
            //                 log::info($xxinvdetcek);
            //                 DB::rollBack();
            //                 dd('stop');
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            log::info($e->getMessage());
            return response()->json([
                'Status' => 'Error',
                'Message' => "Transaction Failed: " . $e->getMessage()
            ], 422);
        }
    }
    public function getLocationData(Request $req)
    {
        $currentPick = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $wonbr = [];
        $wonbrstring = '';
        $wonbr = $req->wonbr;
        $item = $req->item;
        $site = $req->site ?? '';

        $hasil = (new WSAServices())->wsaGetLocationTransfer($wonbr, $item, $site);

        if ($hasil[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        } else {
            $listData = $hasil[1];

            return response()->json(['DataWSA' => $listData], 200);
        }


        // foreach ($listData as $key => $value) {


        //     $wonbrstring = (string)$value->t_wo_nbr;

        //     if (strlen($wonbrstring) == 0) {
        //         $wonbrstring = 'manual';

        //         if ($currentPick != (string)$value->t_pick_nbr) {
        //             $wonbrstring = 'manual';
        //             $currentWo = '';

        //             $detail = [];
        //             $wonbr = [];
        //             $currentPick = (string)$value->t_pick_nbr;

        //             if ($currentWo != $wonbrstring) {
        //                 $currentWo = $wonbrstring;


        //                 $detail[] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                 ];

        //                 $wonbr[$currentWo] = [
        //                     'wonbr' => $wonbrstring,
        //                     'wopart' => '',
        //                     'detail' => $detail
        //                 ];

        //                 $master[$currentPick] = [
        //                     'picknbr' => (string)$value->t_pick_nbr,
        //                     'site' => (string)$value->t_site,
        //                     'status' => (string)$value->t_status,

        //                     'wonbr' => $wonbr
        //                 ];
        //             } else {
        //                 $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //             }
        //         } else {
        //             $wonbrstring = 'manual';
        //             if ($currentWo != $wonbrstring) {
        //                 $currentWo = $wonbrstring;

        //                 $detail[] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //                 $wonbr[$currentWo] = [
        //                     'wonbr' => $currentWo,
        //                     'wopart' => '',
        //                     'detail' => $detail
        //                 ];
        //                 $master[$currentPick] = [
        //                     'picknbr' => (string)$value->t_pick_nbr,
        //                     'site' => (string)$value->t_site,
        //                     'status' => (string)$value->t_status,

        //                     'wonbr' => $wonbr
        //                 ];
        //             } else {
        //                 $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //             }
        //         }
        //     } else {

        //         if ($currentPick != (string)$value->t_pick_nbr) {

        //             $currentWo = '';
        //             $detail = [];
        //             $wonbr = [];
        //             $currentPick = (string)$value->t_pick_nbr;

        //             if ($currentWo != (string)$value->t_wo_nbr) {
        //                 $currentWo = (string)$value->t_wo_nbr;

        //                 $detail[] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //                 $wonbr[$currentWo] = [
        //                     'wonbr' => (string)$value->t_wo_nbr,
        //                     'wopart' => (string)$value->t_wo_part,
        //                     'detail' => $detail
        //                 ];
        //                 $master[$currentPick] = [
        //                     'picknbr' => (string)$value->t_pick_nbr,
        //                     'site' => (string)$value->t_site,
        //                     'status' => (string)$value->t_status,

        //                     'wonbr' => $wonbr
        //                 ];
        //             } else {
        //                 $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //             }
        //         } else {
        //             if ($currentWo != (string)$value->t_wo_nbr) {
        //                 $currentWo = (string)$value->t_wo_nbr;

        //                 $detail[] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //                 $wonbr[$currentWo] = [
        //                     'wonbr' => (string)$value->t_wo_nbr,
        //                     'wopart' => (string)$value->t_wo_part,
        //                     'detail' => $detail
        //                 ];
        //                 $master[$currentPick] = [
        //                     'picknbr' => (string)$value->t_pick_nbr,
        //                     'site' => (string)$value->t_site,
        //                     'status' => (string)$value->t_status,

        //                     'wonbr' => $wonbr
        //                 ];
        //             } else {
        //                 $master[$currentPick]['wonbr'][$currentWo]['detail'][] = [
        //                     'wodpart' => (string)$value->t_wod_part,
        //                     'qtyreq' => (string)$value->t_qty_req,
        //                     'qtypick' => (string)$value->t_qty_pick,
        //                     'qtytopick' => (string)$value->t_qty_pick,
        //                     'qtykemasan' => (string)$value->t_qty_kemasan,
        //                     'lot' => (string)$value->t_lot,
        //                     'id' => (string)$value->t_wo_id,
        //                     'wrh' => (string)$value->t_wrh,
        //                     'level' => (string)$value->t_level,
        //                     'bin' => (string)$value->t_bin,
        //                     'dd' => (string)$value->t_duedate,
        //                     'od' => (string)$value->t_orddate,
        //                     'rd' => (string)$value->t_reldate,
        //                     'ref' => (string)$value->t_ref,
        //                     'um' => (string)$value->t_um,
        //                     'qtyoh' => (string)$value->t_qty_oh,
        //                     'qtytopickkemasan' => (string)$value->t_qty_topick_kem,
        //                     'edfuc' => (string)$value->t_ed_fuc,
        //                     'qtyshp' => (string)$value->t_qty_shp,
        //                     'qtywip' => (string)$value->t_qty_wip,
        //                     'loc' => (string)$value->t_loc,
        //                 ];
        //             }
        //         }
        //     }
        // }

        // return response()->json(
        //     [
        //         'DataWSA' => $master
        //     ],
        //     200
        // );



        // return GeneralResources::collection($data);
    }

    public function wsaWarehouse(Request $req)
    {
        $wsaData = Cache::remember('wsaWarehouse', 60, function () {
            return (new WSAServices())->wsaGenCode('mji_wrh');
        });
        if ($wsaData[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "No Data Available"
            ], 422);
        }

        return response()->json($wsaData[1]);
    }

    public function wsainvdet(Request $req)
    {
        $loc = $req->location;
        $site = $req->site;
        $wrh = $req->wrh;
        $item = $req->item ?? '';

        $wsaData = (new WSAServices())->wsaGetInvDet($site,  $loc, $wrh, $item);
        if ($wsaData[0] == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "No Data Available"
            ], 422);
        }

        return response()->json($wsaData[1]);
    }
    public function nullConversion($data)
    {
        if ($data == null || strtolower($data) == 'null') {
            return '';
        } else {
            return $data;
        }
    }

    public function sendTransferItem(Request $req)
    {
        $data = $req->all();
        $item = $data['item'];
        $sitefrom = $data['sitefrom'];
        $siteto = $data['siteto'];
        $locfrom = $data['locfrom'];
        $locto = $data['locto'];
        $qty = $data['qty'];
        $wh = $this->nullConversion($data['wh']);
        $ref = $this->nullConversion($data['ref']);
        $level = $this->nullConversion($data['level']);
        $bin = $this->nullConversion($data['bin']);
        $lot = $this->nullConversion($data['lot']);
        $hasil = (new QxtendServices())->qxTransferSingleItemTransfer($item, $qty, $sitefrom, $siteto, $locfrom, $locto, $lot, '', '', $wh, '', $level, '', $bin);
        if ($hasil == 'false') {
            return response()->json([
                'Status' => 'Error',
                'Message' => "Transfer Item Failed for Item : " . $item
            ], 422);
        } else {
            return response()->json([
                'Status' => 'Success',
                'Message' => "Transfer Item Success for Item : " . $item
            ], 200);
        }
        return response()->json([
            $item,
            $sitefrom,
            $siteto,
            $locfrom,
            $locto,
            $qty,
            $wh,
            $ref,
            $level,
            $bin,
            $lot
        ]);
    }

    public function issueWorkOrder(Request $req)
    {
        // log::info($req->all());
        $data = $req->input('data');
        $approver = $req->input('approver');
        $status = $req->input('status');
        // $dataall = $req->all();
        // $part = $data['wopart'] ?? '';
        // $qty = $data['qtypick'] ?? '';
        $wonbr = $data['wonbrnbr'] ?? '';
        $woid = $data['woid'] ?? '';
        $part = $data['wopart'] ?? '';
        $site = $data['site'] ?? '2100';
        // $loc = $data['loc'] ?? '';
        $effdate = Carbon::today()->format('Y-m-d');
        // $lotserial = $data['woid'] ?? '';
        $lotserial = '';
        $wodpart = '';
        $qty = 0;
        // log::info($data);
        // $datawo = $data['wonbr'];
        //  $detail = $datawo['detail'];
        DB::beginTransaction();
        try {

            // log::info($data);
            // dd('stop');
            foreach ($data['detail'] as $key => $value) {

                $wodpart = $value['wodpart'];

                $user = $req->approver ?? '';

                // $qty = $value['qtypick'] ?? '0';
                // $lot = $value['lot'] ?? '';
                $qty = 0;
                $lotserial = $value['lot'];
                $currentlot = '';

                // $loc = $value['loc'];


                foreach ($value['locationlist'] as $location) {
                    // if (strtolower($location['status']) == 'yes') {


                    $wrh = $location['wrh'];
                    $level = $location['level'];
                    $bin = $location['bin'];
                    $qtyissue = $location['qtyissue'];
                    $lotlocation = $location['lot'];
                    $locdetail2 = $location['loc'];
                    log::info($part . ' ' . $lotlocation . ' ' . $lotserial);
                    if ($qtyissue != 0) {

                        if ($lotlocation == $lotserial) {
                            $currentlot = $lotserial;
                            $picklist = PicklistShopping::where('ps_number', $wonbr)
                                ->where('ps_part', $wodpart)
                                ->where('ps_lot', $lotserial)
                                // ->where('ps_wo_lot', $woid)
                                ->where('ps_warehouse', $wrh)
                                ->where('ps_level', $level)
                                ->where('ps_bin', $bin)
                                ->where('ps_status', 'Receipt')
                                ->first();
                            $picklistdet = PicklistShoppingDetail::where('ps_id', $picklist->id)
                                ->where('psd_part', $wodpart)
                                ->where('psd_lot', $currentlot)
                                // ->where('psd_wh',  $wrh)
                                ->where('psd_level', $level)
                                ->where('psd_bin', $bin)
                                ->first();

                            $oldloc = $picklistdet->psd_loc;
                        } else {
                            $currentlot = $lotlocation;
                            $picklist = xxinvDet::where('xxinv_part', $wodpart)
                                ->where('xxinv_lot', $lotlocation)
                                ->where('xxinv_wrh', $wrh)
                                ->where('xxinv_level', $level)
                                ->where('xxinv_bin', $bin)
                                ->where('xxinv_loc', '<>', 'WIP')
                                ->first();
                            $oldloc = $picklist->xxinv_loc;
                            // $picklist = PicklistShopping::
                            //     // where('ps_number', $wonbr)
                            //     where('ps_part', $wodpart)
                            //     ->where('ps_lot', $lotlocation)
                            //     // ->where('ps_wo_lot', $woid)
                            //     ->where('ps_warehouse', $wrh)
                            //     ->where('ps_level', $level)
                            //     ->where('ps_bin', $bin)
                            //     ->first();
                        }


                        if (!$picklist) {

                            log::info($wonbr . ' ' . $wodpart . ' ' . $lotserial . ' ' . $woid . ' ' . $wrh . ' ' . $level . ' ' . $bin);
                            return response()->json([
                                'Status' => 'Error',
                                'Message' => "Issue WO Failed for Picklist : " . $wonbr . " Part : " . $part . ' not found'
                            ], 422);
                        } else {
                            // log::channel('Picklist')->info($picklist);


                            // if (
                            //     $currentlot == $lotserial
                            // ) {
                            //     // $picklist->ps_status = 'Issued';
                            //     // $picklist->save();
                            // }


                            $xxinvdet = xxinvDet::where('xxinv_part', $wodpart)
                                ->where('xxinv_site', $site)
                                ->where('xxinv_lot', $currentlot)
                                // ->where('xxinv_loc', $loc)
                                ->where('xxinv_loc', 'WIP')
                                ->where('xxinv_wrh', $wrh)
                                ->where('xxinv_level', $level)
                                ->where('xxinv_bin', $bin)
                                ->first();

                            if ($xxinvdet) {
                                $qtywip = $xxinvdet->xxinv_qty_wip;
                                // $newqty = $qtyissue;
                                $newqtyissue = $qtyissue;

                                if($qtywip != 0 && $qtywip != null && $qtyissue > $qtywip){
                                    $newqtyissue = $newqtyissue - $qtywip; 
                                }
                                else{
                                    $qtywip = $qtyissue;
                                }
                                // $newqty = $xxinvdet->xxinvdet_qty_wip - $qty;

                                $xxinvdet->xxinv_qtyoh = $xxinvdet->xxinv_qtyoh - $qtyissue;
                                $xxinvdet->xxinv_qty_wrh = $xxinvdet->xxinv_qty_wrh - $newqtyissue;
                                $xxinvdet->xxinv_qty_wip = $xxinvdet->xxinv_qty_wip - $qtywip;
                                $xxinvdet->save();

                                $otherxxinvdet =
                                    xxinvDet::where('xxinv_part', $wodpart)
                                    ->where('xxinv_site', $site)
                                    ->where('xxinv_lot', $currentlot)
                                    // ->where('xxinv_loc', $loc)
                                    ->where('xxinv_loc', $oldloc)
                                    ->where('xxinv_wrh', $wrh)
                                    ->where('xxinv_level', $level)
                                    ->where('xxinv_bin', $bin)
                                    ->first();

                                $ref = $otherxxinvdet->xxinv_ref;


                                $newTransactionHistory = new TransactionHistory();
                                $newTransactionHistory->tr_nbr = $wonbr;
                                $newTransactionHistory->tr_order = $wonbr;
                                $newTransactionHistory->tr_program = 'Picklist Module';
                                $newTransactionHistory->tr_activity = 'WO Issue';
                                $newTransactionHistory->tr_user =  Auth::user()->username ?? '';
                                // $newTransactionHistory->tr_part = $data->nama_barang ?? '';
                                $newTransactionHistory->tr_part = $part ?? '';
                                $newTransactionHistory->tr_uom =  '';
                                $newTransactionHistory->tr_line = ''; // Tambahkan nilai tr_line jika diperlukan
                                $newTransactionHistory->tr_lot =  $currentlot ?? '';
                                $newTransactionHistory->tr_qty =  $qtyissue ?? '';
                                $newTransactionHistory->tr_date = date('Y-m-d H:i:s');
                                $newTransactionHistory->tr_reference =  '';
                                $newTransactionHistory->tr_site =  $site ?? '';
                                $newTransactionHistory->tr_location = $oldloc ?? '';
                                $newTransactionHistory->tr_warehouse =  $wrh ?? '';
                                $newTransactionHistory->tr_level = $level ?? '';
                                $newTransactionHistory->tr_bin =  $bin ?? '';
                                $newTransactionHistory->tr_remark = '';
                                $newTransactionHistory->save();
                            }
                        }

                        // }
                        // log::info($xxinvdet);
                        // DB::rollBack();
                        // dd('stop');
                        $qxtendWoIssue = (new QxtendServices())->qxWorkOrderComponentIssue($wonbr,  $woid, $effdate, $wodpart, $qtyissue, $site, $oldloc, $currentlot, $ref);
                        // $effdata =
                        // $qxtendWoIssue = [true, ''];
                        log::info($qxtendWoIssue);
                        if ($qxtendWoIssue[0] === false) {
                            Log::channel('Picklist')->info("Wo issue failed for picklist WO : " . $wonbr . " Part : " . $part);

                            return response()->json([
                                'Status' => 'Error',

                                'Message' => $qxtendWoIssue[1] ?? 'Unknown error occurred'
                            ], 422);
                            //'Message' => "Wo issue failed for picklist : " . $picknbr . " WO : " . $wonbr. " Part : " . $part
                        } else {
                            $cekdata = (new WSAServices())->wsaCekWoStatus($wonbr);
                            if ($cekdata == "true") {

                                $picklist = PicklistShopping::where('ps_number', $wonbr)
                                    ->where('ps_status', 'Receipt')
                                    ->get();
                                foreach ($picklist as $pick) {
                                    $pick->ps_status = 'Issued';
                                    $pick->save();
                                }
                            }
                        }
                    }
                }
            }


            DB::commit();
            return response()->json(
                'success',
                200
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('Picklist')->error("Error during WO issue: " . $e->getMessage());
            return response()->json([
                'Status' => 'Error',
                'Message' => "An error occurred during WO issue: " . $e->getMessage()
            ], 500);
        }
    }
    public function getApproverList(Request $req)
    {

        $user = User::with('getRole')->select('username', 'name')
            ->whereRelation('getRole', 'role_android_acc', 'like', '%AP02%');
        if ($req->has('search') && !empty($req->search)) {
            $user = $user->where('username', 'like', '%' . $req->search . '%')
                ->orWhere('name', 'like', '%' . $req->search . '%');
        }
        $user = $user
            ->orderBy('username', 'asc')->get();
        return response()->json(
            [
                'DataWSA' => $user
            ],
            200
        );
    }
    public function getWorkOrderIssue(Request $req)
    {

        $statusreq = $req->status;
        $wonbr = $req->wonbr ?? '';
        $site = $req->site ?? '';
        $batch = $req->lot ?? '';
        $part = $req->part ?? '';
        if ($batch == 'null') {
            $batch = '';
        }

        // $user = $req->player;
        $status = str_replace('_', ' ', $statusreq);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status);
        // $hasil = (new WSAServices())->wsaGetPickDetail($status, $wonbr, $site, $lot);
        $currentPick = '';
        $currentItem = '';
        $currentWo = '';
        $detail = [];
        $master = [];
        $wonbrarray = [];
        $wonbrstring = '';
        $listitem = [];
        // if ($hasil[0] == 'false') {
        //     return response()->json([
        //         'Status' => 'Error',
        //         'Message' => "Data Not Found."
        //     ], 422);
        // } else {
        //     $listData = $hasil[1];
        // }    

        $checkpicklistshopping = PicklistShopping::with('getPicklistShoppingDetail')->where('ps_status', $statusreq)
            // ->where('ps_approver', $req->player)
            ->when($part != '', fn($query) => $query->where('ps_wo_part', 'like', "%{$part}%"))
            ->when($batch != '', fn($query) => $query->where('ps_wo_batch', 'like', "%{$batch}%"))
            ->get();
        // dd($checkpicklistshopping, $req->all(),$wonbr,$statusreq);
        // dump($checkpicklistshopping);

        $currentWo = '';
        $currentkey = -1;
        if ($checkpicklistshopping) {
            foreach ($checkpicklistshopping as $key => $check) {
                $statusps = $check->ps_status;
                $wonbrps = $check->ps_number;
                $siteps = $check->ps_site ?? '2100';
                $lotps = $check->ps_wo_lot;
                // dd($status,$wonbrps,$siteps,$lotps);
                $item = (string)$check->ps_part ?? '';
                $site = '2100';
                $lot = (string)$check->ps_lot ?? '';
                $wrh = $check->ps_warehouse ?? '';
                $level = $check->ps_level ?? '';
                $bin = $check->ps_bin ?? '';
                $loc = $check->getPicklistShoppingDetail[0]->psd_loc ?? '';

                $locEmpty = xxinvDet::where('xxinv_loc', 'WIP')->where('xxinv_qtyoh', '>', 0)->get();
                $xxinvdet = xxinvDet::with('itemMaster')->where('xxinv_part', $item)
                    ->where('xxinv_site', $site)
                    ->where('xxinv_lot', $lot)
                    ->where('xxinv_wrh', $wrh)
                    ->where('xxinv_level', $level)
                    ->where('xxinv_bin', $bin)
                    ->where('xxinv_loc', 'WIP');



                // ->where('xxinv_qty_wrh','<>',null)
                // ->where('xxinv_qty_wrh','>',0)

                $xxinvdet = $xxinvdet->first();

                $locationlist = [];


                if ($check->ps_lot && count($check->getPicklistShoppingDetail) > 0) {


                    if (
                        // strtolower($xxinvdet->xxinv_loc) == strtolower($value->t_loc)
                        // && 
                        strtolower($xxinvdet->xxinv_lot) == strtolower($check->ps_lot)
                        &&
                        strtolower($xxinvdet->xxinv_part) == strtolower($check->getPicklistShoppingDetail[0]->psd_part)

                    ) {
                        // dd((string)$value->t_nbr);
                        // dump($xxinvdet);

                        if ($currentWo != (string)$check->ps_number) {
                            $detail = [];

                            $currentWo = (string)$check->ps_number;
                            $locationlist[] =  [
                                // 'id' => (string)$value->t_id ?? '',
                                'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                'level' => (string)$xxinvdet->xxinv_level ?? '',
                                'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                'status' => (string)$check->ps_status ?? '',
                                'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                                'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                'lot' => (string)$xxinvdet->xxinv_lot ?? ''
                            ];


                            $detail[] = [
                                'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                                'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                                'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                // (string)$value->t_qty ?? '',
                                'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                                'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                'lot' => (string)$check->ps_lot ?? '',
                                'id' => (string)$check->ps_wo_lot ?? '',
                                'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                'level' => (string)$xxinvdet->xxinv_level ?? '',
                                'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                                'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                                'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                                'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                                'um' => (string)$xxinvdet->itemMaster ? (string)$xxinvdet->itemMaster->im_item_um ?? '' : '',
                                'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                                'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                'edfuc' =>  (string)$xxinvdet->xxinv__chr02 ?? '',
                                'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                                'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                                'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                'locationlist' => $locationlist
                            ];
                            // dd('a');
                            $wonbrarray[$currentWo] = [
                                'wonbrnbr' => (string)$check->ps_number,
                                'wopart' => (string)$check->ps_part,
                                'site' => (string)$check->getPicklistShoppingDetail[0]->psd_site ?? '',
                                'woid' => (string)$check->ps_wo_lot,
                                'wopart' => (string)$check->ps_wo_part,
                                'detail' => $detail
                            ];
                        } else {
                            $locationlist[] =  [
                                // 'id' => (string)$value->t_id ?? '',
                                'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                'level' => (string)$xxinvdet->xxinv_level ?? '',
                                'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                                'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                                'status' => (string)$check->ps_status ?? '',
                                'lot' => (string)$xxinvdet->xxinv_lot ?? '',
                                'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                            ];

                            $wonbrarray[$currentWo]['detail'][] = [
                                'wodpart' => (string)$xxinvdet->xxinv_part ?? '',
                                'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                                'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                                // (string)$value->t_qty ?? '',
                                'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_topick ?? '',
                                'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                'lot' => (string)$check->ps_lot ?? '',
                                'id' => (string)$check->ps_wo_lot ?? '',
                                'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                                'level' => (string)$xxinvdet->xxinv_level ?? '',
                                'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                                'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                                'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                                'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                                'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                                'um' => (string)$xxinvdet->itemMaster ? (string)$xxinvdet->itemMaster->im_item_um ?? '' : '',
                                'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                                'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                                'edfuc' =>  (string)$xxinvdet->xxinv__chr02 ?? '',
                                'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                                'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                                'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                                'locationlist' => $locationlist
                            ];
                        }
                        //     if ($currentWo != (string)$check->ps_number) {
                        //         $locationlist = [];
                        //         $detail = [];

                        //         $currentWo = (string)$check->ps_number;
                        //         $currentkey++;
                        //         $locationlist[] =  [
                        //             // 'id' => (string)$value->t_id ?? '',
                        //             'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                        //             'level' => (string)$xxinvdet->xxinv_level ?? '',
                        //             'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                        //             'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                        //             'status' => (string)$check->ps_status ?? '',
                        //             'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                        //             'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                        //             'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                        //             'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                        //             'lot' => (string)$xxinvdet->xxinv_lot ?? '',
                        //             'locold' => (string)$check->ps_loc


                        //         ];


                        //         $detail[] = [
                        //             'wodpart' => (string)$check->getPicklistShoppingDetail[0]->psd_part ?? '',
                        //             'qtyreq' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_req ?? '',
                        //             'qtypick' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                        //             // (string)$value->t_qty ?? '',
                        //             'qtytopick' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_picked ?? '',
                        //             'qtykemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                        //             'lot' => (string)$check->ps_lot ?? '',
                        //             'id' => (string)$check->ps_wo_lot ?? '',
                        //             'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                        //             'level' => (string)$xxinvdet->xxinv_level ?? '',
                        //             'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                        //             'dd' => (string)$xxinvdet->xxinv_due_date ?? '',
                        //             'od' => (string)$xxinvdet->xxinv_ord_date ?? '',
                        //             'rd' => (string)$xxinvdet->xxinv_rel_date ?? '',
                        //             'ref' => (string)$xxinvdet->xxinv_ref ?? '',
                        //             'um' =>  '',
                        //             'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '',
                        //             'qtytopickkemasan' => (string)$check->getPicklistShoppingDetail[0]->psd_qty_kemasan ?? '',
                        //             'edfuc' =>  '',
                        //             'qtyshp' => (string)$xxinvdet->xxinv_qty_shp ?? '',
                        //             'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '',
                        //             'loc' => (string)$check->getPicklistShoppingDetail[0]->psd_loc ?? '',
                        //             'locationlist' => $locationlist
                        //         ];
                        //         // dd('a');
                        //         $wonbrarray[$currentWo] = [
                        //             'wonbrnbr' => (string)$check->ps_number,
                        //             'wopart' => (string)$xxinvdet->xxinv_qty_part,
                        //             'site' => (string)$xxinvdet->xxinv_site ?? '',
                        //             'woid' => (string)$check->ps_wo_lot,
                        //             'wopart' => (string)$check->ps_wo_part,
                        //             'detail' => $detail
                        //         ];
                        //     } else {
                        //         $wonbrarray[$currentWo]['detail'][$currentkey]['locationlist'][] =  [
                        //             // 'id' => (string)$value->t_id ?? '',
                        //             'wrh' => (string)$xxinvdet->xxinv_wrh ?? '',
                        //             'level' => (string)$xxinvdet->xxinv_level ?? '',
                        //             'bin' => (string)$xxinvdet->xxinv_bin ?? '',
                        //             'qtyloc' => (string)$xxinvdet->xxinv_qty_pick ?? '0',
                        //             'status' => (string)$check->ps_status ?? '',
                        //             'qtyoh' => (string)$xxinvdet->xxinv_qtyoh ?? '0',
                        //             'qtywip' => (string)$xxinvdet->xxinv_qty_wip ?? '0',
                        //             'loc' => (string)$xxinvdet->xxinv_loc ?? '',
                        //             'qtywrh' => (string)$xxinvdet->xxinv_qty_wrh ?? '0',
                        //             'lot' => (string)$xxinvdet->xxinv_lot ?? '',
                        //             'locold' => (string)$check->getPicklistShoppingDetail[0]->psd_loc
                        //         ];


                        //     }
                        // }
                        // else{
                        //     dump($xxinvdet,$value);
                        // }
                    }
                }
            }

            foreach ($wonbrarray as $key => $won) {

                foreach ($won['detail'] as $key2 => $wonbrdetail) {
                    $listarray = [];
                    foreach ($wonbrdetail['locationlist'] as $wonbrdetaildetail) {
                        $listarray[] = $wonbrdetaildetail['lot'];
                    }

                    $newxxinvDet = xxinvDet::where('xxinv_part', '=', $wonbrdetail['wodpart'])
                        ->where('xxinv_loc', 'WIP')
                        ->whereNotIn('xxinv_lot', $listarray)
                        ->get();

                    foreach ($newxxinvDet as $newxxinvDet) {

                        $wonbrarray[$key]['detail'][$key2]['locationlist'][] = [
                            // 'id' => (string)$value->t_id ?? '',
                            'wrh' => (string)$newxxinvDet->xxinv_wrh ?? '',
                            'level' => (string)$newxxinvDet->xxinv_level ?? '',
                            'bin' => (string)$newxxinvDet->xxinv_bin ?? '',
                            'qtyloc' => (string)$newxxinvDet->xxinv_qty_pick ?? '0',
                            'status' => '',
                            'qtyoh' => (string)$newxxinvDet->xxinv_qtyoh ?? '0',
                            'qtywip' => (string)$newxxinvDet->xxinv_qty_wip ?? '0',
                            'loc' => (string)$newxxinvDet->xxinv_loc ?? '',
                            'qtywrh' => (string)$newxxinvDet->xxinv_qty_wrh ?? '0',
                            'lot' => (string)$newxxinvDet->xxinv_lot ?? '',
                            'locold' => (string)$check->ps_loc


                        ];
                    }
                }
            }



            if (count($wonbrarray) > 0) {


                return response()->json(
                    [
                        'DataWSA' => $wonbrarray,

                    ],
                    200
                );
            } else {
                return response()->json([
                    'Status' => 'Error',
                    'Message' => "Data Not Found."
                ], 422);
            }
        } else {

            return response()->json([
                'Status' => 'Error',
                'Message' => "Data Not Found."
            ], 422);
        }



        return GeneralResources::collection($data);
    }
}
