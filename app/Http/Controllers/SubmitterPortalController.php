<?php
namespace App\Http\Controllers;
use App\Models\Competition;use App\Services\CompetitionTableManager;use Illuminate\Http\Request;use Illuminate\Support\Facades\{Auth,DB,Storage};
class SubmitterPortalController extends Controller
{
 public function login(){return view('portal.login');}
 public function authenticate(Request $r){$c=$r->validate(['email'=>'required|email','password'=>'required']);if(Auth::guard('submitter')->attempt($c,$r->boolean('remember'))){$r->session()->regenerate();return redirect()->route('portal.projects');}return back()->withErrors(['email'=>'Email hoặc số điện thoại không chính xác.'])->onlyInput('email');}
 public function index(CompetitionTableManager $tm){$projects=collect();foreach(Competition::all() as $c){$table=$tm->table($c,'projects');if(!\Schema::hasTable($table))continue;foreach(DB::table($table)->where('submitted_by',auth('submitter')->id())->latest('id')->get() as $p){$p->competition=$c;$p->data=json_decode($p->data,true);$projects->push($p);}}return view('portal.projects',compact('projects'));}
 public function show(Competition $competition,int $project,CompetitionTableManager $tm){$p=DB::table($tm->table($competition,'projects'))->where('id',$project)->where('submitted_by',auth('submitter')->id())->first();abort_unless($p,404);$p->data=json_decode($p->data,true);$docs=DB::table($tm->table($competition,'documents'))->where('project_id',$p->id)->get();$members=DB::table($tm->table($competition,'members'))->where('project_id',$p->id)->orderBy('id')->get()->map(function($member){$member->data=json_decode($member->data,true);return $member;});$category=$competition->categories()->find($p->category_id);$audience=$competition->audiences()->find($p->audience_id);return view('portal.show',compact('competition','p','docs','members','category','audience'));}
 public function logout(Request $r){Auth::guard('submitter')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('portal.login');}
}
