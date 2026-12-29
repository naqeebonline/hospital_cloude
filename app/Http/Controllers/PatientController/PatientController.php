<?php

namespace App\Http\Controllers\PatientController;

use App\Http\Controllers\Controller;
use App\Models\Configuration\Relation;
use App\Models\Patient\Patient;
use App\Models\Patient\PatientLocation;
use Illuminate\Support\Carbon;
use Modules\Settings\Entities\District;
use Yajra\DataTables\Facades\DataTables;

class PatientController extends Controller
{
   public function patient_regisration()
   {

      $data["relations"] = Relation::get();
      $data["district"] = District::get();
      $data["locations"] = PatientLocation::get();

      return view("patients.patient_registration", $data);
   }

   public function store_patient_regisration() {
       $data = request()->except(['_token', "id"]);
       $patients = Patient::orderBy("id","desc")->first();
       $number = "AMC-".($patients->id) + 1;
       if(request()->id == 0){
           $data['mr_no'] = $number;
           $data['regdate'] = request()->regdate." ".date("H:i:s");
           // Use patient_type from request, default to hospital_patient if not provided
           $data['patient_type'] = request()->patient_type ?? 'hospital_patient';
       }
      Patient::updateOrCreate(
         ["id" => request()->id],
         $data
      );
       
      return response()->json([
         "status"=> true,
         "message"=> "Record save successfully."
      ]);
      
   }

   public function list_patient(){
      $patients = Patient::where("is_active", 1)->with("location", "district");
      
      // Filter by patient type if provided
      if(request()->has('patient_type') && request()->patient_type != ''){
         $patients = $patients->where('patient_type', request()->patient_type);
      }
      
      return DataTables::of($patients)
         ->addColumn("actions", function ($patient) {
            return '<a href="javascript:void(0)"  data-details=\'' . $patient . '\'  class="btn btn-sm btn-warning edit_record"><i class="tf-icons bx bx-pencil"></i></a> 
                        <button data-id="' . $patient->id . '" class="btn btn-danger btn-sm delete_record"><i class="bx bx-trash tf-icons"></i></button>';
         })
         ->rawColumns(["actions"])
         ->make(true);
   }




   public function patient_admission(){

      $patients = Patient::get();
      return view("patients.patient_admission",compact("patients"));
   }

   public function get_patient_by_cnic(){

       $patient = [];
       $opdCategory = request()->opd_category;
       
      if(request()->mr_number){
          $query = Patient::where("mr_no", request()->mr_number);
          
          // Apply filter based on OPD category
          if($opdCategory === 'package'){
              $query->where('patient_type', 'package_patient');
          }
          
          $patient = $query->get();
      }

      if(request()->cnic){
          $query = Patient::where("cnic", request()->cnic);
          
          // Apply filter based on OPD category
          if($opdCategory === 'package'){
              $query->where('patient_type', 'package_patient');
          }
          
          $patient = $query->get();
      }


      if(count($patient) > 0){
         return response()->json([
            "status"=> true,
            "data"=> $patient
         ]);

      }else if(request()->contact_no){
          $query = Patient::where("contact_no", request()->contact_no);
          
          // Apply filter based on OPD category
          if($opdCategory === 'package'){
              $query->where('patient_type', 'package_patient');
          }
          
          $patient = $query->get();

          return response()->json([
              "status"=> true,
              "data"=> $patient
          ]);
      }else{
          return response()->json([
              "status"=> false,
              "data"=> []
          ]);
      }
   }

    function generateMrNumber() {
        $year = date('y');  // Last 2 digits of the year, e.g., "25"
        $month = date('m'); // 2-digit month, e.g., "07"

        // Get count of appointments for the current year and month
        $count = Patient::whereYear('created_at', date('Y'))
            ->whereMonth('created_at', date('m'))
            ->count();

        $sequence = $count + 1;

        // Sequence should start at 2 digits and grow as needed
        $minLength = 2;
        $dynamicLength = max($minLength, strlen((string)$sequence));
        $paddedSequence = str_pad($sequence, $dynamicLength, '0', STR_PAD_LEFT);

        // Combine year, month, and padded sequence
        return $year . $month . $paddedSequence;
    }


   
   
}
