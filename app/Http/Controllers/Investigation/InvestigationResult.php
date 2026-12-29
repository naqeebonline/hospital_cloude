<?php

namespace App\Http\Controllers\Investigation;

use App\Http\Controllers\Controller;
use App\Models\Configuration\InvestigationParameter;
use App\Models\Configuration\InvestigationSubCategory;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\FinanceVoucher;
use App\Models\ParameterHeading;
use App\Models\Patient\InvestigationResult as PatientInvestigationResult;
use App\Models\Patient\Patient;
use App\Models\Patient\PatientInvestigation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use LDAP\Result;
use Yajra\DataTables\Facades\DataTables;

class InvestigationResult extends Controller
{
    //
    public function investigation_result()
    {
        return view("laboratory.investigation_result", [
            'completed_from_date' => Carbon::now()->subDays(6)->toDateString(),
            'completed_to_date' => Carbon::now()->toDateString(),
        ]);
    }

    public function investigation_result_list()
    {
        $investigations = PatientInvestigation::query()
            ->select([
                'patient_investigations.id',
                'patient_investigations.invoice_no',
                'patient_investigations.patient_id',
                'patient_investigations.investigation_sub_category_id',
                'patient_investigations.inv_date',
                'patient_investigations.inv_out_date',
                'patient_investigations.patient_type',
                'patient_investigations.status',
                'patient_investigations.is_active',
            ])
            ->where('patient_investigations.status', 0)
            ->where('patient_investigations.is_active', 1)
            ->with([
                'patient:id,name,mr_no,gender',
                'investigation:id,name',
            ])
            ->orderByDesc('patient_investigations.id');

        return DataTables::of($investigations)
            ->editColumn('status', function ($row) {
                return $row->status == 1
                    ? '<span class="badge bg-success badge-success">Success</span>'
                    : '<span class="badge bg-dark badge-warning">Pending</span>';
            })
            ->editColumn('patient_type', function ($row) {
                return $row->patient_type == 'general_patient'
                    ? '<span class="badge bg-success badge-success">General Patient</span>'
                    : '<span class="badge bg-danger badge-danger">Sehat Card Patient</span>';
            })
            ->filterColumn('patient.name', function ($query, $keyword) {
                $query->whereHas('patient', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('mr_no', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('investigation.name', function ($query, $keyword) {
                $query->whereHas('investigation', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%");
                });
            })
            ->addColumn("actions", function ($investigation) {
                $html = '<a href="' . route('pos.investigation_add_result', [$investigation->id, $investigation->investigation_sub_category_id]) . '" class="btn btn-sm btn-warning">Result</a>';
                if ((int) $investigation->status === 1) {
                    $html .= ' <a href="' . route('pos.print_inv_result', [$investigation->id]) . '" class="btn btn-sm btn-success btn-inline-block">Print</a>';
                }
                return $html;
            })
            ->rawColumns(["status", "actions", "patient_type"])
            ->make(true);
    }

    public function investigation_completed_list()
    {
        $fromDate = request('from_date', Carbon::now()->subDays(6)->toDateString());
        $toDate = request('to_date', Carbon::now()->toDateString());

        $investigations = PatientInvestigation::query()
            ->select([
                'patient_investigations.id',
                'patient_investigations.invoice_no',
                'patient_investigations.patient_id',
                'patient_investigations.investigation_sub_category_id',
                'patient_investigations.inv_date',
                'patient_investigations.inv_out_date',
                'patient_investigations.inv_comment',
                'patient_investigations.status',
            ])
            ->where('patient_investigations.status', 1)
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('patient_investigations.inv_out_date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('patient_investigations.inv_out_date', '<=', $toDate);
            })
            ->with([
                'patient:id,name,mr_no,gender',
                'investigation:id,name',
            ])
            ->orderByDesc('patient_investigations.inv_out_date');

        return DataTables::of($investigations)
            ->editColumn('status', function ($row) {
                return $row->status == 1
                    ? '<span class="badge bg-success badge-success">Success</span>'
                    : '<span class="badge bg-dark badge-warning">Pending</span>';
            })
            ->filterColumn('patient.name', function ($query, $keyword) {
                $query->whereHas('patient', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('mr_no', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('patient.mr_no', function ($query, $keyword) {
                $query->whereHas('patient', function ($q) use ($keyword) {
                    $q->where('mr_no', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('investigation.name', function ($query, $keyword) {
                $query->whereHas('investigation', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%");
                });
            })
            ->addColumn("actions", function ($investigation) {
                $buttons = '<a href="' . route('pos.investigation_add_result', [$investigation->id, $investigation->investigation_sub_category_id]) . '" class="btn btn-sm btn-warning">Result</a>';
                if ((int) $investigation->status === 1) {
                    $buttons .= ' <a href="' . route('pos.print_inv_result', [$investigation->id]) . '" class="btn btn-sm btn-success btn-inline-block">Print</a>';
                }
                if (getUserRole() == "Super Admin") {
                    $buttons .= ' <a href="javascript:void(0)" data-id="' . $investigation->id . '" class="btn btn-sm btn-danger delete_result">Delete</a>';
                }
                return $buttons;
            })
            ->rawColumns(["status", "actions"])
            ->make(true);
    }



    public function store_inv_result()
    {
       // dd(request()->all());
        $investigation  = $data["investigation"] = PatientInvestigation::find(request()->inv_id);
        $inv_result = PatientInvestigationResult::where("patient_investigation_id", request()->inv_id)->get();
        foreach ($inv_result as $result) {
            $result->delete();
        }

        if(request()->is_textual){
            PatientInvestigationResult::create([
                "patient_investigation_id" => request()->inv_id,
                "result_text_value" => request()->result_text_value,
                "result_entry_date" => Carbon::now(),
                "created_by" => auth()->user()->id,
                "updated_by" => auth()->user()->id,
            ]);
        }else{

                foreach (request()->parameter_id as $key => $paramenter) {

                    PatientInvestigationResult::create([
                        "patient_investigation_id" => request()->inv_id,
                        "parameter_id" => $paramenter,
                        "result_value" => request()->result[$key],
                        "result_text_value" => request()->result_text_value[$key],
                        "result_entry_date" => Carbon::now(),
                        "created_by" => auth()->user()->id,
                        "updated_by" => auth()->user()->id,
                    ]);
                }


        }

       /* $current_investigation =  PatientInvestigation::with(['consultant'])->where("id",request()->inv_id)->first();
        if($current_investigation && $current_investigation->status == 0 && $current_investigation->consultant_share_amount > 0){
            $voucher = generateVoucherNumber("investigation_shares",auth()->user()->id);
            $voucher_data = [
                "voucher_number" =>$voucher,
                "voucher_type"   => "investigation_shares",
                'user_id' => auth()->user()->id,
                'created_by' => auth()->user()->id,
                "voucher_date"   => date("Y-m-d"),
                "total_amount"   => $current_investigation->consultant_share_amount,
                "remarks"   => "Investigation Shares of Doctor ".$current_investigation->consultant->name ?? "",
                "created_by"   =>  auth()->user()->id,
                "approved_by"   => auth()->user()->id,
                "approved_at"   => date("Y-m-d H:i:s"),
                "created_at"   =>  date("Y-m-d H:i:s"),
            ];
            $voucher = FinanceVoucher::create($voucher_data);

            $rec = [
                'voucher_id' => $voucher->id,
                'transaction_date' => today(),
                'amount' => $current_investigation->consultant_share_amount,
                'debit_head_id' => financeHeadId('doctor_commission'),  // Doctor commision expense
                'credit_head_id' => $current_investigation->consultant->finance_head_id, // Dr. Naqeeb Ahmad (Liability)
                'reference_type' => 'commission',
                'reference_id' => $current_investigation->id,
                'user_id' => auth()->user()->id,
                'created_by' => auth()->user()->id,
                'remarks' => 'Lab shares of Invoice#'.$current_investigation->id.' posted to Doctor: '.$current_investigation->consultant->name ?? "".' Account. posted by '.auth()->user()->name,
                'created_at' => now()
            ];
            FinanceTransaction::insert($rec);
        }*/


        $investigation->status = 1;
        $investigation->inv_out_date = Carbon::now();
        $investigation->is_sync = 0;
        $investigation->inv_comment = request()->inv_comment;
        $investigation->update();
        
        return response()->json([
            "status"=> true,
            "message" => "Result Added"
        ]);
        
    }


    public function print_inv_result($inv_id)
    {
        $data["result"] = PatientInvestigation::where("id", $inv_id)->where("status", 1)->with("patient", "subCategory.main_category", "investigationResult.parameter", "admission.consultant","consultant")->first();

        $data['inv_sub_category'] = InvestigationSubCategory::where(['id'=>$data["result"]->investigation_sub_category_id])->first();
        foreach ($data["result"]->investigationResult as $key => $value){
            $value->parameter_heading = $value->parameter->parameter_heading->name ?? '';
        }

       // $res = collect($data["result"]->investigationResult)->groupBy('parameter_heading')->toArray();
        //dd($data["result"]->investigationResult);
        return view("reports.investigation_result", $data);
    }

    public function print_out_user_inv_result($inv_id)
    {
        $inv_id = Crypt::decrypt($inv_id);
        $data["result"] = PatientInvestigation::where("id", $inv_id)
            ->where("status", 1)
            ->with("patient", "subCategory.main_category", "investigationResult.parameter", "admission.consultant", "consultant")
            ->first();

        $data['inv_sub_category'] = InvestigationSubCategory::where(['id'=>$data["result"]->investigation_sub_category_id])->first();

        foreach ($data["result"]->investigationResult as $key => $value) {
            $value->parameter_heading = $value->parameter->parameter_heading->name ?? '';
        }

        // generate pdf
       // $pdf = Pdf::loadView('reports.print_out_user_inv_result', $data);

        // download with filename
       // return $pdf->download('investigation-result-'.$inv_id.'.pdf');
        return view("reports.print_out_user_inv_result", $data);
    }

    public function investigation_add_result($inv_id, $cat_id)
    {
        $data["investigation"] = PatientInvestigation::find($inv_id);
        $data['patient'] = Patient::where("id",$data["investigation"]->patient_id)->first();
        $sub_category = InvestigationSubCategory::find($cat_id);

        $data['sub_category'] = $sub_category;
        $data['is_textual'] = ($sub_category->is_parameter == 0) ? 1: 0;


        $data["is_ict"] = ($sub_category->is_ict == 1) ? true : false;

        $heading = ParameterHeading::where(["investigation_sub_category_id"=>$cat_id])->orWhere("id",1)->orderBy("id","asc")->get();
        foreach ($heading as $key => $value){
            $value->parameters = InvestigationParameter::where("is_active",1)
                ->where("parameter_heading_id",$value->id)
                ->where("investigation_sub_category_id", $cat_id)->orderBy("index_number","asc")->get();
        }

        $data['all_data'] = $heading;
        $data["parameters"] = InvestigationParameter::where("is_active",1)->where("investigation_sub_category_id", $cat_id)->orderBy("index_number","asc")->get();

        // return $paramenters;
        $data["result"] = PatientInvestigationResult::where("patient_investigation_id", $inv_id)->get();

        return view("laboratory.add_investigation_result", $data);
    }

    public function delete_investigation_result($patient_investigation_id)
    {
        $results = PatientInvestigationResult::where('patient_investigation_id', $patient_investigation_id)->get();

        foreach ($results as $result) {
            $result->delete();
        }

        return redirect()->back();
    }
}
