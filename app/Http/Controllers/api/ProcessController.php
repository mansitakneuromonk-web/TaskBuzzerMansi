<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dependence;
use App\Models\Item;
use App\Models\Process;
use App\Models\ProcessCategory;
use App\Models\Tag;
use App\Models\User;
use App\Services\ImageService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\MockObject\ReturnValueNotConfiguredException;

class ProcessController extends Controller
{
    public function addProcess(Request $request)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'process_name' => 'required|string',
                'select_category' => 'required|string',
                'select_tag' => 'nullable|string',
                'process_description' => 'nullable|string'
            ]);

            if ($validate->fails()) {
                return $this->sendError("Validation error", $validate->errors());
            }

            $process = Process::create([
                'process_name' => $request->process_name,
                'select_category' => $request->select_category,
                'select_tag' => $request->select_tag,
                'process_description' => $request->process_description
            ]);

            DB::commit();
            return $this->sendResponse($process, "Process created successfully!!");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function createCategory(Request $request)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'name' => 'required|string'
            ]);

            if ($validate->fails()) {
                return $this->sendError("Validation error", $validate->errors());
            }

            $category = Category::create([
                'name' => $request->name,
            ]);

            DB::commit();
            return $this->sendResponse($category, "Category created successfully!!");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function createTag(Request $request)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'name' => 'required|string'
            ]);

            if ($validate->fails()) {
                return $this->sendError("Validation error", $validate->errors());
            }

            $category = Tag::create([
                'name' => $request->name,
            ]);

            DB::commit();
            return $this->sendResponse($category, "Tag created successfully!!");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function createProcess(Request $request, ImageService $imageService)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'process_name' => 'required|string|unique:processes,process_name',
                'category_id' => 'array|required',
                'category_id.*' => 'integer|exists:categories,id',
                // 'tag' => 'array',
                'tag_id' => 'required|integer|exists:tags,id',
                'process_description' => 'nullable|string',
                'process_logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|min:50|max:2048'
            ]);

            if ($validate->fails()) {
                return $this->sendError("Validation error", $validate->errors());
            }

            $imagepath = null;
            if ($request->hasFile('process_logo')) {
                $img = $imageService->upload($request->file('process_logo'), 'ProcessLogo');
                $imagepath = $img['path'];
                $imageurl = $img['url'];
            }

            // $category=ProcessCategory::
            $process = Process::create([
                'process_name' => $request->process_name,
                // 'category_id' => $request->category_id,
                'tag_id' => $request->tag_id,
                'process_description' => $request->process_description,
                'process_logo' => $imageurl
            ]);
            $syncResult = $process->categories()->sync($request->category_id);
            $category_id = $syncResult['attached'];
            // $category_id = Category::where('id', $request->category_id)->get(['id', 'name']);

            // $tag_id = Tag::where('id', $request->tag_id)->get(['id', 'name']);


            DB::commit();
            return $this->sendResponse([
                'id' => $process->id,
            ], "Process created successfully!!");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function updateProcess(Request $request)
    {
        DB::beginTransaction();
        try {

            $process = Process::find($request->id);
            if (!$process) {
                return $this->sendError("process not found");
            }

            $process->update([]);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }
    public function createItem(Request $request, ImageService $imageService)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'process_id' => 'required|exists:processes,id',
                'item_name' => 'required|string|unique:items,item_name',
                'assignee_id' => 'required|integer|exists:users,id',
                'reporter_id' => 'array|required',
                'reporter_id.*' => 'integer|exists:users,id',
                'assign_time' => 'required',
                'item_description' => 'required|string',
                'attachment' => 'nullable|file|mimes:png,jpg,pdf,webp,jpeg|max:2048',
                'dependence_id' => 'array|required',
                'dependence_id.*' => 'integer|exists:dependences,id'

            ]);
            if ($validate->fails()) {
                return $this->sendError("validation Error", $validate->errors());
            }

            $attachmentpath = null;
            if ($request->hasFile('attachment')) {
                $file = $imageService->upload($request->file('attachment'), 'itemfile');
                $attachmentpath = $file['path'];
                $url = $file['url'];
            }

            $item = Item::create([
                'process_id' => $request->process_id,
                'item_name' => $request->item_name,
                'createdBy_User_id' => Auth::id(),
                'assignee_id' => $request->assignee_id,
                'assign_time' => $request->assign_time,
                'item_description' => $request->item_description,
                'attachment' => $url
            ]);
            //    dd($item->id, Item::all());
            $syncResult = $item->reporters()->syncWithoutDetaching($request->reporter_id);
            $reporter_id = $syncResult['attached'];

            // Attach dependences
            $result = $item->dependences()->syncWithoutDetaching($request->dependence_id);
            $dependence_id = $result['attached'];
            // $dependence_id = $item->dependences()->sync($request->dependence_id);
            // $reporter_id = $item->users()->sync($request->reporter_id);

            DB::commit();
            return $this->sendResponse(
                $data = [
                    'item' => $item,
                    'reporter' => $reporter_id,
                    'dependence' => $dependence_id
                ],
                "item created successfully"
            );
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }

    public function createDependence(Request $request)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'name' => 'required|string'
            ]);
            if ($validate->fails()) {
                return $this->sendError("validation Error", $validate->errors());
            }

            $dependence = Dependence::create([
                'name' => $request->name
            ]);
            DB::commit();
            return $this->sendResponse($dependence, "Dependence created successfully!!");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }

    public function getProcessDataBySearch(Request $request)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'search' => 'required|string'
            ]);
            if ($validate->fails()) {
                return $this->sendError("validation error", $validate->errors());
            }

            $process = Process::with(
                [
                    'categories:id,name',
                    'tag',
                    'item',
                    'item.user',
                    'item.dependences:id,name',
                    'item.reporters:id,name'
                ]
            )                // ->where('process_name', $request->process_name)
                ->where(function ($q) use ($request) {
                    $q->where('process_name', 'LIKE', '%' . $request->search . '%')
                        ->orWhere('process_description', 'LIKE', '%' . $request->search . '%');
                })
                // ->first()
                ->get();


            if (!$process) {
                return $this->sendError("process not found");
            }
            DB::commit();
            return $this->sendResponse($process, "Details of processes");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function getAllProcess()
    {
        DB::beginTransaction();
        try {
            $process = Process::with(
                [
                    'categories:id,name',
                    'tag',
                    'item',
                    'item.user',
                    'item.dependences:id,name',
                    'item.reporters:id,name'
                ]
            )->paginate(5);
            DB::commit();
            return $this->sendResponse($process, "List of process");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("Something went wrong", $e->getMessage(), 500);
        }
    }

    public function getByIdProcess(Request $request)
    {
        DB::beginTransaction();
        try {
            $process = Process::with(
                [
                    'categories:id,name',
                    'tag',
                    'item',
                    'item.user',
                    'item.dependences:id,name',
                    'item.reporters:id,name'
                ]
            )->find($request->id);
            DB::commit();
            return $this->sendResponse($process, "processes details");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }

    public function updateProcessLogo(Request $request, ImageService $imageService)
    {
        DB::beginTransaction();
        try {
            $validate = Validator::make($request->all(), [
                'process_logo' => 'sometimes|file|mimes:png,pdf,jpg,webp,jpeg|max:2048',
                'process_name' => 'sometimes|string',
                'category_id'   => 'sometimes|array',
                'category_id.*' => 'integer|exists:categories,id',
                'tag_id' => 'sometimes|integer|exists:tags,id',
                'process_description' => 'sometimes|string',
            ]);
            if ($validate->fails()) {
                return $this->sendError("validation error", $validate->errors());
            }
            $process = Process::find($request->id);
            if (!$process) {
                return $this->sendError("process not found");
            }

            $process->update($request->only('process_name', 'process_description','tag_id'));
            // $process->update($request->all(), [
            //     'process_name' => $request->process_name,
            //     'process_description' => $request->process_description,
            // ]);

            if ($request->hasFile('process_logo')) {
                if ($process->process_logo) {
                    $imageService->delete($process->process_logo);
                }
                $img = $imageService->upload($request->file('process_logo'), 'ProcessLogo');
                $process->process_logo = $img['url'];
            }
            $process->categories()->sync($request->category_id);

            $process->save();
            DB::commit();
            return $this->sendResponse($process, "process updated successfully");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }

    public function deleteProcess(Request $request)
    {
        DB::beginTransaction();
        try {
            $process = Process::with([
                'categories',
                'item',
                'item.reporters',
                'item.dependences'
            ])
                ->find($request->id);

            if (!$process) {
                return $this->sendError("Process not found");
            }

            foreach ($process->item as $item) {
                $item->reporters()->detach();
                $item->dependences()->detach();
                $item->delete();
            }
            $process->delete();

            DB::commit();
            return $this->sendResponse($process, "process deleted suceessfully");
        } catch (Exception $e) {

            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage(), 500);
        }
    }

    public function signup(Request $request)
    {
        DB::beginTransaction();
        try {
            $validateuser = validator::make(
                $request->all(),
                [
                    'name' => 'required',
                    'email' => 'required|email|unique:users,email',
                    'password' => 'required',

                ]
            );
            if ($validateuser->fails()) {
                return $this->sendError("validation error", $validateuser->errors());
            }

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),

            ]);

            $token = auth('api')->login($user);
            //dd($token);


            DB::commit();
            // return $this->respondWithToken($token);
            return $this->sendResponse($user->id, "created successfully");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage());
        }
    }

    public function login(Request $request)
    {
        DB::beginTransaction();
        try {
            $validateUser = validator::make(
                $request->all(),
                [
                    'email' => 'required|email',
                    'password' => 'required',
                ]
            );

            if ($validateUser->fails()) {
                return $this->sendError("validation error", $validateUser->errors());
            }

            $credentials = $request->only('email', 'password');
            if (! $token = auth()->attempt($credentials)) {
                return $this->sendError("Email or Password does not match");
            }
            DB::commit();
            return $this->sendResponse($token, "User logged in successfully");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        DB::beginTransaction();
        try {
            auth('api')->logout();
            DB::commit();

            return $this->sendResponse([], "you logged out successfully");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->sendError("something went wrong", $e->getMessage());
        }
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer'
        ]);
    }
}
