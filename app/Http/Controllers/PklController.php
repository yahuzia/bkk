<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Jurusan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PklController extends Controller
{
    private function admin(){ abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin','staff_bkk','kepala_sekolah','guru_kaprog']),403); }
    private function manage(?Pkl $pkl = null): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasAnyRole(['admin', 'staff_bkk', 'guru_kaprog']), 403);
        if ($pkl && ($kaprogJurusan = $this->kaprogJurusanId())) {
            abort_unless($pkl->jurusan_id === $kaprogJurusan, 403, 'Anda hanya dapat mengelola data PKL jurusan binaan Anda.');
        }
    }
    private function authorizeImport(){ abort_unless(Auth::user() && Auth::user()->hasAnyRole(['admin','staff_bkk','guru_kaprog']),403); }

    private function kaprogJurusanId(): ?int
    {
        $user = Auth::user();
        if ($user && $user->hasRole('guru_kaprog') && ! $user->hasAnyRole(['admin', 'staff_bkk', 'kepala_sekolah'])) {
            return $user->jurusan_id;
        }
        return null;
    }

    public function index(Request $r)
    {
        $this->admin();
        $q = Pkl::with(['jurusan','perusahaan'])->latest();
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            $q->where('jurusan_id', $kaprogJurusan);
        }
        if($r->filled('status')) $q->where('status',$r->status);
        if($r->filled('q')){ $t=$r->q; $q->where(fn($w)=>$w->where('nama_siswa','like',"%$t%")->orWhere('nis','like',"%$t%")->orWhere('nama_perusahaan','like',"%$t%")); }
        $pkls = $q->paginate(20)->withQueryString();
        return view('admin.pkl.index', compact('pkls'));
    }

    public function create()
    {
        $this->manage();
        $kaprogJurusan = $this->kaprogJurusanId();
        $jurusans = $kaprogJurusan ? Jurusan::where('id', $kaprogJurusan)->get() : Jurusan::orderBy('nama')->get();
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();

        return view('admin.pkl.form', [
            'pkl' => new Pkl(['jurusan_id' => $kaprogJurusan]),
            'jurusans' => $jurusans,
            'perusahaans' => $perusahaans,
        ]);
    }

    public function store(Request $r)
    {
        $this->manage();
        $payload = $this->validateData($r);
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            $payload['jurusan_id'] = $kaprogJurusan;
        }
        $p = Pkl::create($payload);
        ActivityLog::record('pkl_buat', 'Data PKL ditambah: '.$p->nama_siswa, $p);

        return redirect()->route('admin.pkl.index')->with('success', 'Data PKL disimpan.');
    }

    public function edit(Pkl $pkl)
    {
        $this->manage($pkl);
        $kaprogJurusan = $this->kaprogJurusanId();
        $jurusans = $kaprogJurusan ? Jurusan::where('id', $kaprogJurusan)->get() : Jurusan::orderBy('nama')->get();
        $perusahaans = Perusahaan::orderBy('nama_perusahaan')->get();

        return view('admin.pkl.form', ['pkl' => $pkl, 'jurusans' => $jurusans, 'perusahaans' => $perusahaans]);
    }

    public function update(Request $r, Pkl $pkl)
    {
        $this->manage($pkl);
        $payload = $this->validateData($r);
        if ($kaprogJurusan = $this->kaprogJurusanId()) {
            $payload['jurusan_id'] = $kaprogJurusan;
        }
        $pkl->update($payload);

        return redirect()->route('admin.pkl.index')->with('success', 'Data PKL diperbarui.');
    }

    public function destroy(Pkl $pkl)
    {
        $this->manage($pkl);
        $pkl->delete();

        return back()->with('success', 'Data PKL dihapus.');
    }

    public function template(): StreamedResponse
    {
        $this->admin();
        return response()->stream(function(){
            $out=fopen('php://output','w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out,['nama_siswa','nis','kelas','kode_jurusan','nama_perusahaan','pembimbing_sekolah','pembimbing_industri','tanggal_mulai(YYYY-MM-DD)','tanggal_selesai(YYYY-MM-DD)','status(berjalan/selesai/dibatalkan)']);
            fputcsv($out,['Siswa Contoh','12345','XII TKJ 1','TKJ','PT Contoh','Guru A','Industri B','2026-01-06','2026-04-06','berjalan']);
            fclose($out);
        },200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="template-import-pkl.csv"']);
    }

    public function importForm(){ $this->authorizeImport(); return view('admin.pkl.import'); }

    public function importPreview(Request $r)
    {
        $this->authorizeImport();
        $kaprogJurusan = $this->kaprogJurusanId();
        $r->validate(['file'=>['required','file','mimes:csv,txt','max:5120']]);
        $rows=$this->readCsv($r->file('file')->getRealPath());
        $jurusans=Jurusan::pluck('id','kode')->mapWithKeys(fn($id,$k)=>[strtoupper(trim($k))=>$id])->all();
        $perusahaans=Perusahaan::pluck('id','nama_perusahaan')->mapWithKeys(fn($id,$n)=>[strtolower(trim($n))=>$id])->all();
        $preview=[]; $errors=[];
        foreach($rows as $i=>$row){
            $line=$i+2; $nama=trim($row['nama_siswa'] ?? ''); $rowErrors=[];
            if($nama==='') $rowErrors[]='nama_siswa wajib';
            $kode=strtoupper(trim($row['kode_jurusan'] ?? ''));
            if($kode!=='' && !isset($jurusans[$kode])) $rowErrors[]='kode_jurusan tidak dikenal';
            $resolvedJurusanId = $jurusans[$kode] ?? $kaprogJurusan;
            if ($kaprogJurusan && $resolvedJurusanId && $resolvedJurusanId !== $kaprogJurusan) {
                $rowErrors[] = 'kode_jurusan bukan jurusan binaan Anda';
            }
            $status=strtolower(trim($row['status(berjalan/selesai/dibatalkan)'] ?? $row['status'] ?? 'berjalan'));
            if(!in_array($status,['berjalan','selesai','dibatalkan'])) $rowErrors[]='status tidak valid';
            $pName=strtolower(trim($row['nama_perusahaan'] ?? ''));
            $preview[]=['line'=>$line,'ok'=>empty($rowErrors),'errors'=>$rowErrors,'raw'=>$row,'jurusan_id'=>$resolvedJurusanId,'perusahaan_id'=>$perusahaans[$pName] ?? null,'status'=>$status];
            if($rowErrors) $errors[]="Baris $line: ".implode(', ',$rowErrors);
        }
        $r->session()->put('pkl_import_preview',$preview);
        return view('admin.pkl.import', compact('preview','errors'));
    }

    public function importCommit(Request $r)
    {
        $this->authorizeImport();
        $preview=$r->session()->get('pkl_import_preview',[]);
        if(empty($preview)) return redirect()->route('admin.pkl.import')->with('error','Tidak ada data impor.');
        $ok=0;$skip=0;
        foreach($preview as $row){
            if(!$row['ok']){ $skip++; continue; }
            $raw=$row['raw'];
            Pkl::create([
                'nama_siswa'=>trim($raw['nama_siswa'] ?? ''),
                'nis'=>trim($raw['nis'] ?? '') ?: null,
                'kelas'=>trim($raw['kelas'] ?? '') ?: null,
                'jurusan_id'=>$row['jurusan_id'],
                'perusahaan_id'=>$row['perusahaan_id'],
                'nama_perusahaan'=>trim($raw['nama_perusahaan'] ?? '') ?: null,
                'pembimbing_sekolah'=>trim($raw['pembimbing_sekolah'] ?? '') ?: null,
                'pembimbing_industri'=>trim($raw['pembimbing_industri'] ?? '') ?: null,
                'tanggal_mulai'=>trim($raw['tanggal_mulai(yyyy-mm-dd)'] ?? $raw['tanggal_mulai'] ?? '') ?: null,
                'tanggal_selesai'=>trim($raw['tanggal_selesai(yyyy-mm-dd)'] ?? $raw['tanggal_selesai'] ?? '') ?: null,
                'status'=>$row['status'],
                'catatan'=>trim($raw['catatan'] ?? '') ?: null,
            ]);
            $ok++;
        }
        $r->session()->forget('pkl_import_preview');
        ActivityLog::record('import_pkl',"Impor PKL: $ok berhasil, $skip dilewati.", null, ['ok'=>$ok,'skip'=>$skip]);
        return redirect()->route('admin.pkl.index')->with('success',"Impor PKL selesai: $ok ditambahkan, $skip dilewati.");
    }

    private function readCsv(string $path): array
    {
        $h=fopen($path,'r'); if(!$h) return [];
        $firstLine = fgets($h);
        if ($firstLine === false) { fclose($h); return []; }
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ','))
            ? ';'
            : ((substr_count($firstLine, "\t") > substr_count($firstLine, ',')) ? "\t" : ',');
        rewind($h);
        $header=null;$rows=[];
        while(($data=fgetcsv($h,0,$delimiter))!==false){ if($header===null){ $data[0]=preg_replace('/^\xEF\xBB\xBF/','',$data[0] ?? ''); $header=array_map(fn($v)=>strtolower(trim($v)),$data); continue; } if(count(array_filter($data,fn($v)=>trim((string)$v)!==''))===0) continue; $row=[]; foreach($header as $i=>$k){ $row[$k]=$data[$i] ?? ''; } $rows[]=$row; }
        fclose($h); return $rows;
    }

    private function validateData(Request $r): array
    {
        return $r->validate([
            'nama_siswa'=>['required','string','max:255'],
            'nis'=>['nullable','string','max:50'],
            'kelas'=>['nullable','string','max:50'],
            'jurusan_id'=>['nullable','exists:jurusans,id'],
            'perusahaan_id'=>['nullable','exists:perusahaans,id'],
            'nama_perusahaan'=>['nullable','string','max:255'],
            'pembimbing_sekolah'=>['nullable','string','max:255'],
            'pembimbing_industri'=>['nullable','string','max:255'],
            'tanggal_mulai'=>['nullable','date'],
            'tanggal_selesai'=>['nullable','date','after_or_equal:tanggal_mulai'],
            'status'=>['required','in:berjalan,selesai,dibatalkan'],
            'catatan'=>['nullable','string'],
        ]);
    }
}
