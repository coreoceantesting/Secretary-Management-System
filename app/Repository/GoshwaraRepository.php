<?php

namespace App\Repository;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Goshwara;
use App\Models\Meeting;
use App\Models\UserMeeting;

class GoshwaraRepository
{
    public function index($request)
    {
        $goshwara = Goshwara::when(isset($request->from) && $request->from != "", function ($q) use ($request) {
            return $q->whereDate('date', '>=', date('Y-m-d', strtotime($request->from)));
        })->when(isset($request->to) && $request->to != "", function ($q) use ($request) {
            return $q->whereDate('date', '<=', date('Y-m-d', strtotime($request->to)));
        })->when(Auth::user()->hasRole('Clerk'), function ($query) {
            return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->where('is_sent', 1)->with(['meeting', 'department', 'assignGoshwaraToAgenda']);

        if (Auth::user()->roles[0]->name == "Department")
            $goshwara = $goshwara->where('department_id', Auth::user()->department_id)->latest()->get();
        else
            $goshwara = $goshwara->latest()->get();

        return $goshwara;
    }

    public function getMeetingName()
    {
        return Meeting::get();
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            $file = null;
            if ($request->hasFile('goshwarafile')) {
                // Validate the uploaded file
                $uploadedFile = $request->goshwarafile;
                
                // Check if it's a valid PDF
                if ($uploadedFile->getMimeType() !== 'application/pdf') {
                    Log::warning('Invalid file type uploaded: ' . $uploadedFile->getMimeType());
                    DB::rollback();
                    return false;
                }
                
                // Check file size (minimum 100 bytes)
                if ($uploadedFile->getSize() < 100) {
                    Log::warning('File too small: ' . $uploadedFile->getSize() . ' bytes');
                    DB::rollback();
                    return false;
                }
                
                // Validate PDF header before storing
                $tempPath = $uploadedFile->getRealPath();
                $handle = fopen($tempPath, 'rb');
                $header = fread($handle, 5);
                fclose($handle);
                
                if (strpos($header, '%PDF') !== 0) {
                    Log::warning('Invalid PDF header in uploaded file');
                    DB::rollback();
                    return false;
                }
                
                $originalName = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $uploadedFile->getClientOriginalExtension();
                $fileName = 'goshwara_' . time() . '_' . str_replace(' ', '_', $originalName) . '.' . $extension;
                $file = $uploadedFile->storeAs('goshwara', $fileName);
                
                // Verify file was stored correctly
                if (!Storage::exists($file)) {
                    Log::error('File storage failed for: ' . $fileName);
                    DB::rollback();
                    return false;
                }
                
                Log::info('Goshwara file stored successfully: ' . $file);
            }
            $request['file'] = $file;
            $request['department_id'] = Auth::user()->department_id;
            $request['status'] = 'current';
            Goshwara::create($request->all());

            DB::commit();
            return true;
        } catch (\Exception $e) {
            Log::error('Goshwara store error: ' . $e->getMessage());
            DB::rollback();
            return false;
        }
    }

    public function edit($id)
    {
        $goshwara = Goshwara::find($id);

        return $goshwara;
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $goshwara = Goshwara::find($id);
            $file = $goshwara->file;
            if ($request->hasFile('goshwarafile')) {
                // Validate the uploaded file
                $uploadedFile = $request->goshwarafile;
                
                // Check if it's a valid PDF
                if ($uploadedFile->getMimeType() !== 'application/pdf') {
                    Log::warning('Invalid file type uploaded: ' . $uploadedFile->getMimeType());
                    DB::rollback();
                    return false;
                }
                
                // Check file size (minimum 100 bytes)
                if ($uploadedFile->getSize() < 100) {
                    Log::warning('File too small: ' . $uploadedFile->getSize() . ' bytes');
                    DB::rollback();
                    return false;
                }
                
                // Validate PDF header before storing
                $tempPath = $uploadedFile->getRealPath();
                $handle = fopen($tempPath, 'rb');
                $header = fread($handle, 5);
                fclose($handle);
                
                if (strpos($header, '%PDF') !== 0) {
                    Log::warning('Invalid PDF header in uploaded file');
                    DB::rollback();
                    return false;
                }
                
                if ($goshwara->file != "") {
                    if (Storage::exists($goshwara->file)) {
                        Storage::delete($goshwara->file);
                    }
                }
                $originalName = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $uploadedFile->getClientOriginalExtension();
                $fileName = 'goshwara_' . time() . '_' . str_replace(' ', '_', $originalName) . '.' . $extension;
                $file = $uploadedFile->storeAs('goshwara', $fileName);
                
                // Verify file was stored correctly
                if (!Storage::exists($file)) {
                    Log::error('File storage failed for: ' . $fileName);
                    DB::rollback();
                    return false;
                }
                
                Log::info('Goshwara file updated successfully: ' . $file);
            }
            $request['file'] = $file;
            $goshwara->update($request->all());

            DB::commit();
            return true;
        } catch (\Exception $e) {
            Log::error('Goshwara update error: ' . $e->getMessage());
            DB::rollback();
            return false;
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $goshwara = Goshwara::find($id);
            if ($goshwara->file != "") {
                if (Storage::exists($goshwara->file)) {
                    Storage::delete($goshwara->file);
                }
            }

            $goshwara->delete();
            DB::commit();

            return true;
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollback();
            return false;
        }
    }

    // function to get send list
    public function send($request)
    {
        $goshwara = Goshwara::with(['meeting'])->where('is_sent', 0)->latest()->where('department_id', Auth::user()->department_id)->orderBy('updated_at', 'desc')->get();

        return $goshwara;
    }

    public function postSend($request)
    {
        DB::beginTransaction();
        try {
            $goshwara = Goshwara::find($request->id);
            $goshwara->sent_by = Auth::user()->id;
            $goshwara->date = date('Y-m-d H:i:s');
            $goshwara->is_sent = 1;
            $goshwara->save();
            DB::commit();

            return true;
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollback();
            return false;
        }
    }

    public function show($id)
    {
        return Goshwara::with(['department', 'sentBy', 'meeting'])->where('id', $id)->first();
    }

    // public function getSelectedStatus($status)
    // {
    //     return Goshwara::with(['department', 'meeting'])->where([
    //         'is_mayor_selected' => $status,
    //         'is_sent' => 1
    //     ])->get();
    // }

    // public function saveMayorSelectedStatus($request)
    // {
    //     $goshwara = Goshwara::find($request->id);
    //     $goshwara->is_mayor_selected = 1;
    //     $goshwara->selected_datetime = date('Y-m-d h:i:s');
    //     $goshwara->selected_by = Auth::user()->id;

    //     if ($goshwara->save()) {
    //         return true;
    //     }
    // }
}
