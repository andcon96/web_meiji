<?php

namespace App\Services;

use App\Models\API\OtherShipmentPreparation\OtherShipmentPreparationApproval;
use App\Models\API\OtherShipmentPreparation\OtherShipmentPreparationApprovalHist;
use App\Models\API\OtherShipmentPreparation\OtherShipmentPreparationDet;
use App\Models\API\OtherShipmentPreparation\OtherShipmentPreparationHist;
use App\Models\API\OtherShipmentPreparation\OtherShipmentPreparationMstr;
use App\Models\API\OtherShipmentSchedule\OtherShipmentScheduleDet;
use App\Models\API\OtherShipmentSchedule\OtherShipmentScheduleHist;
use App\Models\API\OtherShipmentSchedule\OtherShipmentScheduleLoc;
use App\Models\API\OtherShipmentSchedule\OtherShipmentScheduleMstr;
use App\Models\API\OtherTransactionConfirm\OtherTransactionConfirm;
use App\Models\API\xxinvDet;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\API\TransactionHistory;

class OtherShipmentPreparationServices
{
    public function saveOtherShipmentPreparation($approver, $ossmId, $otherShipmentPreparation, $activeConnection)
    {
        DB::beginTransaction();

        try {
            // Buat other shipment preparation mstr + det
            $otherShipmentPreparationMstr = OtherShipmentPreparationMstr::find($ossmId);
            if (! $otherShipmentPreparationMstr) {
                $otherShipmentPreparationMstr = new OtherShipmentPreparationMstr();
                $otherShipmentPreparationMstr->created_by = Auth::user()->id;
                $otherShipmentPreparationMstr->ospm_number = $ossmId;
            } else {
                $ospmNumber = $otherShipmentPreparationMstr->ospm_number;
                // Hapus semua detail dan lokasi terkait
                $othershipmentpreparationdet = OtherShipmentPreparationDet::where('ospm_id', $otherShipmentPreparationMstr->id)->get();
                foreach ($othershipmentpreparationdet as $prepDet) {
                    $location = OtherShipmentScheduleLoc::find($prepDet->ossl_id);
                    if ($location) {
                        $location->delete();
                        $prepDet->delete();
                    }
                }
            }
            $totalMatch = 0;
            $otherShipmentPreparationMstr->ospm_status = 'Draft';
            $otherShipmentPreparationMstr->save();

            foreach ($otherShipmentPreparation as $key => $shipmentPreparation) {

                $otherShipmentScheduleDet = OtherShipmentScheduleDet::with(['getOtherShipmentScheduleMaster'])
                    ->find($shipmentPreparation['id']);

                if ($otherShipmentScheduleDet) {
                    // Ambil shipment schedule master ID
                    if ($key == 0) {
                        $idOtherShipmentScheduleMstr = $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->id;
                    }

                    $otherShipmentScheduleDet->ossd_qty_pick += $shipmentPreparation['totalPickedQty'];
                    // $otherShipmentScheduleDet->ossd_qty_ord += $shipmentPreparation['totalPickedQty'];

                    foreach ($shipmentPreparation['locations'] as $locationDetail) {
                        if ($locationDetail['qtyPick'] <= 0) {
                            continue;
                        }
                        $qtyTransfer = $locationDetail['qtyPick'];

                        // 1. Save Location Detail
                        $otherShipmentScheduleLocation = new OtherShipmentScheduleLoc();
                        $otherShipmentScheduleLocation->ossd_id = $otherShipmentScheduleDet->id;
                        $otherShipmentScheduleLocation->ossl_site = $locationDetail['site'] ?? '2100';
                        $otherShipmentScheduleLocation->ossl_warehouse = $locationDetail['wh'] ?? '-';
                        $otherShipmentScheduleLocation->ossl_location = $locationDetail['loc'] ?? '-';
                        $otherShipmentScheduleLocation->ossl_lotserial = $locationDetail['lot'] ?? '-';
                        $otherShipmentScheduleLocation->ossl_level = $locationDetail['level'] ?? '-';
                        $otherShipmentScheduleLocation->ossl_bin = $locationDetail['bin'] ?? '-';
                        $otherShipmentScheduleLocation->ossl_qty_to_pick = $otherShipmentScheduleDet->ossd_qty_ord ?? 0;
                        $otherShipmentScheduleLocation->ossl_qty_pick = $locationDetail['qtyPick'] ?? 0;
                        $otherShipmentScheduleLocation->created_by = Auth::user()->id;
                        $otherShipmentScheduleLocation->save();


                        // Update shipment schedule location
                        // $otherShipmentScheduleLocation = OtherShipmentScheduleLoc::where('id', $locationDetail['id'])->first();
                        // $otherShipmentScheduleLocation->ossl_qty_pick = $locationDetail['qtyPick'] ?? 0;
                        // $otherShipmentScheduleLocation->updated_by = Auth::user()->id;
                        // $otherShipmentScheduleLocation->save();

                        // Insert ke history shipment schedule
                        $otherShipmentScheduleHistory = new OtherShipmentScheduleHist();
                        $otherShipmentScheduleHistory->ossh_number = $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_number;
                        $otherShipmentScheduleHistory->ossh_cust_code =
                            $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_cust_code;
                        $otherShipmentScheduleHistory->ossh_cust_desc =
                            $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_cust_desc;
                        $otherShipmentScheduleHistory->ossh_status_mstr =
                            $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_status;
                        $otherShipmentScheduleHistory->ossd_part = $otherShipmentScheduleDet->ossd_part;
                        $otherShipmentScheduleHistory->ossd_desc = $otherShipmentScheduleDet->ossd_desc;
                        $otherShipmentScheduleHistory->ossd_uom = $otherShipmentScheduleDet->ossd_uom;
                        $otherShipmentScheduleHistory->ossd_qty_ord = $otherShipmentScheduleDet->ossd_qty_ord;
                        $otherShipmentScheduleHistory->ossd_qty_pick = $otherShipmentScheduleDet->ossd_qty_pick;
                        $otherShipmentScheduleHistory->ossd_status_det = $otherShipmentScheduleDet->ossd_status;
                        $otherShipmentScheduleHistory->ossd_sent_to_qad = $otherShipmentScheduleDet->ossd_sent_to_qad;
                        $otherShipmentScheduleHistory->ossl_site = $otherShipmentScheduleLocation->ossl_site;
                        $otherShipmentScheduleHistory->ossl_warehouse = $otherShipmentScheduleLocation->ossl_warehouse;
                        $otherShipmentScheduleHistory->ossl_location = $otherShipmentScheduleLocation->ossl_location;
                        $otherShipmentScheduleHistory->ossl_lotserial = $otherShipmentScheduleLocation->ossl_lotserial;
                        $otherShipmentScheduleHistory->ossl_level = $otherShipmentScheduleLocation->ossl_level;
                        $otherShipmentScheduleHistory->ossl_bin = $otherShipmentScheduleLocation->ossl_bin;
                        $otherShipmentScheduleHistory->ossl_qty_to_pick = $otherShipmentScheduleLocation->ossl_qty_to_pick;
                        $otherShipmentScheduleHistory->ossl_qty_pick = $otherShipmentScheduleLocation->ossl_qty_pick;
                        $otherShipmentScheduleHistory->ossl_action = 'Create';
                        $otherShipmentScheduleHistory->created_by = Auth::user()->id;
                        $otherShipmentScheduleHistory->save();

                        $qtyPick = (float) ($locationDetail['qtyPick'] ?? 0);

                        if ($qtyPick > 0) {
                            $inventory = xxinvDet::where('xxinv_lot', $locationDetail['lot'])
                                ->where('xxinv_bin', $locationDetail['bin'] ?? '0')
                                ->where('xxinv_level', $locationDetail['level'] ?? '0')
                                ->first();

                            if (! $inventory) {
                                throw new \Exception('Inventory tidak ditemukan.');
                            }

                            //$inventory->xxinv_qtyoh = max(0, (float) $inventory->xxinv_qtyoh - $qtyPick);
                            $inventory->xxinv_qty_wrh = max(0, (float) $inventory->xxinv_qty_wrh - $qtyPick);
                            $inventory->xxinv_qty_shp = max(0, (float) $inventory->xxinv_qty_shp + $qtyPick);
                            $inventory->save();

                            // -------------------------------------------------------------
                            //  INSERT GENERAL TRANSACTION HISTORY
                            // -------------------------------------------------------------
                            $newTransactionHistory = new TransactionHistory();
                            $newTransactionHistory->tr_nbr       = $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_number ?? '';
                            $newTransactionHistory->tr_order     = '';
                            $newTransactionHistory->tr_program   = 'Other Transaction Module';
                            $newTransactionHistory->tr_activity  = 'Preparation Other Transaction';
                            $newTransactionHistory->tr_user      = Auth::user()->name ?? '';
                            $newTransactionHistory->tr_part      = $shipmentPreparation['ossdPart'] ?? $otherShipmentScheduleDet->ossd_part;
                            $newTransactionHistory->tr_uom       = $otherShipmentScheduleDet->ossd_uom ?? '';
                            $newTransactionHistory->tr_line      = '';
                            $newTransactionHistory->tr_lot       = $locationDetail['lot'] ?? '';
                            $newTransactionHistory->tr_qty       = $qtyPick;
                            $newTransactionHistory->tr_date      = now();
                            $newTransactionHistory->tr_reference = $ossmId ?? '';
                            $newTransactionHistory->tr_site      = $locationDetail['site'] ?? '2100';
                            $newTransactionHistory->tr_location  = $locationDetail['loc'] ?? '-';
                            $newTransactionHistory->tr_warehouse = $locationDetail['wh'] ?? '';
                            $newTransactionHistory->tr_level     = $locationDetail['level'] ?? '0';
                            $newTransactionHistory->tr_bin       = $locationDetail['bin'] ?? '0';
                            $newTransactionHistory->tr_remark    = 'Preparation Other Transaction';
                            $newTransactionHistory->save();
                        }
                    }

                    $otherShipmentScheduleDet->save();

                    if ($otherShipmentScheduleDet->ossd_qty_ord == $otherShipmentScheduleDet->ossd_qty_pick) {
                        $totalMatch += 1;
                    }
                }
            }

            $otherShipmentPreparationMstr->ospm_status = 'Waiting for approval';
            $otherShipmentPreparationMstr->save();

            // Buat packing replenishment detail + Buat packing replenishment history
            foreach ($otherShipmentPreparation as $shipmentPreparation) {
                foreach ($shipmentPreparation['locations'] as $locationDetail) {
                    if ($locationDetail['qtyPick'] <= 0) {
                        continue;
                    }
                    $othershipmentscheduledetloc = OtherShipmentScheduleLoc::where('ossd_id', $shipmentPreparation['id'])
                        ->where('ossl_warehouse', $locationDetail['wh'])
                        ->where('ossl_site', $locationDetail['site'])
                        ->where('ossl_bin', $locationDetail['bin'])
                        ->where('ossl_level', $locationDetail['level'])
                        ->where('ossl_location', $locationDetail['loc'])
                        ->where('ossl_lotserial', $locationDetail['lot'])
                        ->first();

                    $shipmentPreparationDet = OtherShipmentPreparationDet::where('ospm_id', $otherShipmentPreparationMstr->id)
                        ->where('ossl_id', $othershipmentscheduledetloc->id)
                        ->first();

                    if ($shipmentPreparationDet == null) {
                        $shipmentPreparationDet = new OtherShipmentPreparationDet();
                        $shipmentPreparationDet->ospm_id = $otherShipmentPreparationMstr->id;
                        $shipmentPreparationDet->ossl_id = $othershipmentscheduledetloc->id;
                        $shipmentPreparationDet->ospd_status = 'Yes';
                        $shipmentPreparationDet->created_by = Auth::user()->id;
                        $shipmentPreparationDet->save();
                    }

                    $otherShipmentPreparationHist = new OtherShipmentPreparationHist();
                    $otherShipmentPreparationHist->osph_number = $ossmId;
                    $otherShipmentPreparationHist->osph_item = $shipmentPreparation['ossdPart'];
                    $otherShipmentPreparationHist->osph_site = $locationDetail['site'];
                    $otherShipmentPreparationHist->osph_warehouse = $locationDetail['wh'];
                    $otherShipmentPreparationHist->osph_location = $locationDetail['loc'];
                    $otherShipmentPreparationHist->osph_lotserial = $locationDetail['lot'];
                    $otherShipmentPreparationHist->osph_level = $locationDetail['level'];
                    $otherShipmentPreparationHist->osph_bin = $locationDetail['bin'];
                    $otherShipmentPreparationHist->osph_qty_to_pick = $locationDetail['qtyToPick'];
                    $otherShipmentPreparationHist->osph_qty_pick = $locationDetail['qtyPick'];
                    $otherShipmentPreparationHist->osph_status_qad = 'Yes';
                    $otherShipmentPreparationHist->osph_status = $otherShipmentPreparationMstr->ospm_status;
                    $otherShipmentPreparationHist->osph_action = 'Create';
                    $otherShipmentPreparationHist->created_by = Auth::user()->id;
                    $otherShipmentPreparationHist->save();
                }
            }

            // Approver langsung saat create packing replenishment
            $otherShipmentPreparationApproval = new OtherShipmentPreparationApproval();
            $otherShipmentPreparationApproval->ospm_id = $otherShipmentPreparationMstr->id;
            $otherShipmentPreparationApproval->ospa_sequence = 1;
            $otherShipmentPreparationApproval->ospa_user_approver = $approver;
            $otherShipmentPreparationApproval->ospa_status = 'Waiting for confirmation';
            $otherShipmentPreparationApproval->created_by = Auth::user()->id;
            $otherShipmentPreparationApproval->updated_by = Auth::user()->id;
            $otherShipmentPreparationApproval->save();

            $otherShipmentScheduleMstr = OtherShipmentScheduleMstr::with([
                'getOtherShipmentScheduleDetail.getOtherShipmentScheduleLocation',
            ])->find($idOtherShipmentScheduleMstr);

            $otherShipmentScheduleMstr->ossm_status = 'Preparation';
            $otherShipmentScheduleMstr->updated_by = Auth::user()->id;
            $otherShipmentScheduleMstr->save();

            foreach ($otherShipmentScheduleMstr->getOtherShipmentScheduleDetail as $otherShipmentScheduleDet) {
                foreach ($otherShipmentScheduleDet->getOtherShipmentScheduleLocation as $otherShipmentScheduleLocation) {
                    $otherShipmentScheduleHistory = new OtherShipmentScheduleHist();
                    $otherShipmentScheduleHistory->ossh_number = $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_number;
                    $otherShipmentScheduleHistory->ossh_cust_code =
                        $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_cust_code;
                    $otherShipmentScheduleHistory->ossh_cust_desc =
                        $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_cust_desc;
                    $otherShipmentScheduleHistory->ossh_status_mstr =
                        $otherShipmentScheduleDet->getOtherShipmentScheduleMaster->ossm_status;
                    $otherShipmentScheduleHistory->ossd_part = $otherShipmentScheduleDet->ossd_part;
                    $otherShipmentScheduleHistory->ossd_desc = $otherShipmentScheduleDet->ossd_desc;
                    $otherShipmentScheduleHistory->ossd_uom = $otherShipmentScheduleDet->ossd_uom;
                    $otherShipmentScheduleHistory->ossd_qty_ord = $otherShipmentScheduleDet->ossd_qty_ord;
                    $otherShipmentScheduleHistory->ossd_qty_pick = $otherShipmentScheduleDet->ossd_qty_pick;
                    $otherShipmentScheduleHistory->ossd_status_det = $otherShipmentScheduleDet->ossd_status;
                    $otherShipmentScheduleHistory->ossd_sent_to_qad = $otherShipmentScheduleDet->ossd_sent_to_qad;
                    $otherShipmentScheduleHistory->ossl_site = $otherShipmentScheduleLocation->ossl_site;
                    $otherShipmentScheduleHistory->ossl_warehouse = $otherShipmentScheduleLocation->ossl_warehouse;
                    $otherShipmentScheduleHistory->ossl_location = $otherShipmentScheduleLocation->ossl_location;
                    $otherShipmentScheduleHistory->ossl_lotserial = $otherShipmentScheduleLocation->ossl_lotserial;
                    $otherShipmentScheduleHistory->ossl_level = $otherShipmentScheduleLocation->ossl_level;
                    $otherShipmentScheduleHistory->ossl_bin = $otherShipmentScheduleLocation->ossl_bin;
                    $otherShipmentScheduleHistory->ossl_qty_to_pick = $otherShipmentScheduleLocation->ossl_qty_to_pick;
                    $otherShipmentScheduleHistory->ossl_qty_pick = $otherShipmentScheduleLocation->ossl_qty_pick;
                    $otherShipmentScheduleHistory->ossl_action = 'Shipper Create';
                    $otherShipmentScheduleHistory->created_by = Auth::user()->id;
                    $otherShipmentScheduleHistory->save();
                }
            }

            DB::commit();

            return true;
        } catch (Exception $err) {
            DB::rollBack();

            Log::channel('otherShipmentPreparation')->info($err);

            return false;
        }
    }
    public function rejectOtherShipmentPreparation($otherShipmentPreparation, $reason, $otherShipmentScheduleNumber)
    {
        DB::beginTransaction();

        try {
            $idothershipment = $otherShipmentPreparation['ospm_id'];

            $otherShipmentPreparationApprovalData = OtherShipmentPreparationApproval::where('ospm_id', $otherShipmentPreparation['id'])->first();
            // $otherShipmentPreparationApprovalData->ospa_status = 'Rejected';
            // $otherShipmentPreparationApprovalData->ospa_reason = $reason;
            // $otherShipmentPreparationApprovalData->updated_by = Auth::user()->id;
            // $otherShipmentPreparationApprovalData->save();

            $otherShipmentPreparationApprovalHist = new OtherShipmentPreparationApprovalHist();
            $otherShipmentPreparationApprovalHist->ospm_number =
                $otherShipmentPreparation['get_other_shipment_preparation_mstr']['ospm_number'];
            $otherShipmentPreparationApprovalHist->ospah_sequence = $otherShipmentPreparationApprovalData->ospa_sequence;
            $otherShipmentPreparationApprovalHist->ospah_user_approver = $otherShipmentPreparationApprovalData->ospa_user_approver;
            $otherShipmentPreparationApprovalHist->ospah_alt_user_approver = $otherShipmentPreparationApprovalData->ospa_alt_user_approver;
            $otherShipmentPreparationApprovalHist->ospah_status = $otherShipmentPreparationApprovalData->ospa_status;
            $otherShipmentPreparationApprovalHist->ospah_reason = $otherShipmentPreparationApprovalData->ospa_reason;
            $otherShipmentPreparationApprovalHist->created_by = Auth::user()->id;
            $otherShipmentPreparationApprovalHist->save();



            $otherShipmentScheduleMstr = OtherShipmentScheduleMstr::where('ossm_number', $otherShipmentScheduleNumber)->first();
            $otherShipmentScheduleMstr->ossm_status = 'Rejected';
            $otherShipmentScheduleMstr->updated_by = Auth::user()->id;
            $otherShipmentScheduleMstr->save();

            $otherShipmentPreparationMaster = OtherShipmentPreparationMstr::where(
                'id',
                $otherShipmentPreparation['get_other_shipment_preparation_mstr']['id'],
            )->first();


            // $otherShipmentPreparationMaster->ospm_status = 'Rejected';
            // $otherShipmentPreparationMaster->save();

            // Rollback inventory dan qty pick
            $otherShipmentPreparationMaster = OtherShipmentPreparationMstr::with([
                'getOtherShipmentPreparationDet.getOtherShipmentScheduleLocation.getOtherShipmentScheduleDet',
            ])->find($otherShipmentPreparation['get_other_shipment_preparation_mstr']['id']);

            foreach ($otherShipmentPreparationMaster->getOtherShipmentPreparationDet as $prepDet) {

                $location = $prepDet->getOtherShipmentScheduleLocation;

                if (! $location) {
                    continue;
                }

                $qtyPick = (float) $location->ossl_qty_pick;

                if ($qtyPick > 0) {

                    // Kembalikan stok ke xxinv
                    $inventory = xxinvDet::where('xxinv_lot', $location->ossl_lotserial)
                        ->where('xxinv_bin', $location->ossl_bin ?? '0')
                        ->where('xxinv_level', $location->ossl_level ?? '0')
                        ->first();

                    if ($inventory) {
                        //$inventory->xxinv_qtyoh += $qtyPick; 
                        $inventory->xxinv_qty_wrh += $qtyPick;
                        $inventory->xxinv_qty_shp -= $qtyPick;
                        $inventory->save();
                    }

                    // Kurangi qty pick di detail schedule
                    $scheduleDet = $location->getOtherShipmentScheduleDet;
                    if ($scheduleDet) {
                        $scheduleDet->ossd_qty_pick = max(
                            0,
                            (float) $scheduleDet->ossd_qty_pick - $qtyPick
                        );
                        $scheduleDet->save();
                    }

                    // -------------------------------------------------------------
                    //  INSERT GENERAL TRANSACTION HISTORY (REJECT / ROLLBACK)
                    // -------------------------------------------------------------
                    $newTransactionHistory = new TransactionHistory();
                    $newTransactionHistory->tr_nbr       = $otherShipmentScheduleNumber ?? '';
                    $newTransactionHistory->tr_order     = '';
                    $newTransactionHistory->tr_program   = 'Other Transaction Module';
                    $newTransactionHistory->tr_activity  = 'Reject Other Transaction ';
                    $newTransactionHistory->tr_user      = Auth::user()->name;
                    $newTransactionHistory->tr_part      = $scheduleDet->ossd_part ?? '';
                    $newTransactionHistory->tr_uom       = $scheduleDet->ossd_uom ?? '';
                    $newTransactionHistory->tr_line      = '';
                    $newTransactionHistory->tr_lot       = $location->ossl_lotserial ?? '';
                    $newTransactionHistory->tr_qty       = $qtyPick; // Kuantitas stok yang dikembalikan
                    $newTransactionHistory->tr_date      = now();
                    $newTransactionHistory->tr_reference = $otherShipmentPreparation['get_other_shipment_preparation_mstr']['ospm_number'] ?? '';
                    $newTransactionHistory->tr_site      = $location->ossl_site ?? '2100';
                    $newTransactionHistory->tr_location  = $location->ossl_location ?? '';
                    $newTransactionHistory->tr_warehouse = $location->ossl_warehouse ?? '';
                    $newTransactionHistory->tr_level     = $location->ossl_level ?? '0';
                    $newTransactionHistory->tr_bin       = $location->ossl_bin ?? '0';
                    $newTransactionHistory->tr_remark    = $reason ?? 'Rejected Other Shipment Preparation';
                    $newTransactionHistory->save();

                    // Reset qty pick location
                    $location->ossl_qty_pick = 0;
                    $location->updated_by = Auth::user()->id;
                    $location->save();
                    // $prepDet->delete();
                    // $location->delete();
                }
            }
            OtherTransactionConfirm::where('otpm_id', $idothershipment)->delete();
            OtherShipmentPreparationApproval::where('ospm_id', $idothershipment)->delete();
            OtherShipmentPreparationDet::where('ospm_id', $idothershipment)->delete();
            OtherShipmentPreparationMstr::where('id',$idothershipment)->delete();

            DB::commit();

            return true;
        } catch (Exception $err) {
            DB::rollBack();

            Log::channel('otherShipmentPreparation')->info($err);

            return false;
        }
    }

    public function approveOtherShipmentPreparation($shipmentPreparation, $reason, $otherShipmentScheduleNumber, $activeConnection)
    {
        DB::beginTransaction();

        try {
            $otherShipmentPreparationApproval = OtherShipmentPreparationApproval::where('id', $shipmentPreparation['id'])->first();
            $otherShipmentPreparationApproval->ospa_status = 'Approved';
            $otherShipmentPreparationApproval->ospa_reason = $reason;
            $otherShipmentPreparationApproval->updated_by = Auth::user()->id;
            $otherShipmentPreparationApproval->save();

            $otherShipmentPreparationApprovalHist = new OtherShipmentPreparationApprovalHist();
            $otherShipmentPreparationApprovalHist->ospm_number = $shipmentPreparation['get_other_shipment_preparation_mstr']['ospm_number'];
            $otherShipmentPreparationApprovalHist->ospah_sequence = $otherShipmentPreparationApproval->ospa_sequence;
            $otherShipmentPreparationApprovalHist->ospah_user_approver = $otherShipmentPreparationApproval->ospa_user_approver;
            $otherShipmentPreparationApprovalHist->ospah_alt_user_approver = $otherShipmentPreparationApproval->ospa_alt_user_approver;
            $otherShipmentPreparationApprovalHist->ospah_status = $otherShipmentPreparationApproval->ospa_status;
            $otherShipmentPreparationApprovalHist->ospah_reason = $otherShipmentPreparationApproval->ospa_reason;
            $otherShipmentPreparationApprovalHist->created_by = Auth::user()->id;
            $otherShipmentPreparationApprovalHist->save();

            $otherShipmentScheduleMaster = OtherShipmentScheduleMstr::with([
                'getOtherShipmentScheduleDetail.getOtherShipmentScheduleLocation',
            ])
                ->where('ossm_number', $otherShipmentScheduleNumber)
                ->first();

            $otherShipmentScheduleMaster->ossm_status = 'Approve';
            $otherShipmentScheduleMaster->updated_by = Auth::user()->id;
            $otherShipmentScheduleMaster->save();

            $otherShipmentPreparationMaster = OtherShipmentPreparationMstr::with(['getOtherShipmentPreparationDet'])
                ->where('id', $shipmentPreparation['get_other_shipment_preparation_mstr']['id'])
                ->first();
            $otherShipmentPreparationMaster->ospm_status = 'Shipper Created';
            $otherShipmentPreparationMaster->save();

            // 🔹 Buat record Other Transaction Confirm (paralel dengan ShipperConfirm)
            $otherTransactionConfirm = new OtherTransactionConfirm();
            $otherTransactionConfirm->otpm_id = $otherShipmentPreparationMaster->id;
            $otherTransactionConfirm->otc_sequence = 1;
            $otherTransactionConfirm->otc_user_approver = Auth::user()->id;
            $otherTransactionConfirm->otc_status = 'Waiting for confirmation';
            $otherTransactionConfirm->created_by = Auth::user()->id;
            $otherTransactionConfirm->save();

            // -------------------------------------------------------------
            //  INSERT GENERAL TRANSACTION HISTORY (APPROVE)
            // -------------------------------------------------------------
            if ($otherShipmentScheduleMaster) {
                foreach ($otherShipmentScheduleMaster->getOtherShipmentScheduleDetail as $scheduleDet) {
                    foreach ($scheduleDet->getOtherShipmentScheduleLocation as $location) {
                        if ((float)$location->ossl_qty_pick > 0) {
                            $newTransactionHistory = new TransactionHistory();
                            $newTransactionHistory->tr_nbr       = $otherShipmentScheduleNumber ?? '';
                            $newTransactionHistory->tr_order     = '';
                            $newTransactionHistory->tr_program   = 'Other Transaction Module';
                            $newTransactionHistory->tr_activity  = 'Approve Other Transaction  ';
                            $newTransactionHistory->tr_user      = Auth::user()->name ?? '';
                            $newTransactionHistory->tr_part      = $scheduleDet->ossd_part ?? '';
                            $newTransactionHistory->tr_uom       = $scheduleDet->ossd_uom ?? '';
                            $newTransactionHistory->tr_line      = '';
                            $newTransactionHistory->tr_lot       = $location->ossl_lotserial ?? '';
                            $newTransactionHistory->tr_qty       = $location->ossl_qty_pick;
                            $newTransactionHistory->tr_date      = now();
                            $newTransactionHistory->tr_reference = $shipmentPreparation['get_other_shipment_preparation_mstr']['ospm_number'] ?? '';
                            $newTransactionHistory->tr_site      = $location->ossl_site ?? '2100';
                            $newTransactionHistory->tr_location  = $location->ossl_location ?? '';
                            $newTransactionHistory->tr_warehouse = $location->ossl_warehouse ?? '';
                            $newTransactionHistory->tr_level     = $location->ossl_level ?? '0';
                            $newTransactionHistory->tr_bin       = $location->ossl_bin ?? '0';
                            $newTransactionHistory->tr_remark    = $reason ?? 'Approved Other Shipment Preparation';
                            $newTransactionHistory->save();
                        }
                    }
                }
            }

            $fieldName = 'mji_pack_dock';

            DB::commit();

            return true;
        } catch (Exception $err) {
            DB::rollBack();

            Log::channel('otherShipmentPreparation')->info($err);

            return false;
        }
    }
}
