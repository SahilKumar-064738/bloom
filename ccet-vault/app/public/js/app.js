const API='/api';let page=1,totalPages=1,currentFileId=null;
const $=id=>document.getElementById(id);

document.addEventListener('DOMContentLoaded',()=>{
    loadBranches();loadSubjects();loadFiles();
    $('searchBtn').onclick=()=>{page=1;loadFiles();};
    $('searchInput').onkeypress=e=>{if(e.key==='Enter'){page=1;loadFiles();}};
    $('clearFilters').onclick=()=>{$('searchInput').value='';$('branchFilter').value='';$('yearFilter').value='';$('subjectFilter').value='';$('typeFilter').value='';page=1;loadSubjects();loadFiles();};
    [$('branchFilter'),$('yearFilter'),$('subjectFilter'),$('typeFilter')].forEach(el=>{el.onchange=()=>{page=1;if(el.id!=='typeFilter'&&el.id!=='subjectFilter')loadSubjects();loadFiles();};});
    $('prevPage').onclick=()=>{if(page>1){page--;loadFiles();}};
    $('nextPage').onclick=()=>{if(page<totalPages){page++;loadFiles();}};
    $('closeModal').onclick=closeModal;
    $('modal').querySelector('.modal-overlay').onclick=closeModal;
    $('downloadBtn').onclick=()=>{if(currentFileId)location.href=`${API}/files/${currentFileId}/download`;};
    document.onkeydown=e=>{if(e.key==='Escape')closeModal();};
});

async function loadBranches(){
    const d=await fetch(`${API}/branches`).then(r=>r.json());
    if(Array.isArray(d))$('branchFilter').innerHTML='<option value="">All Branches</option>'+d.map(b=>`<option value="${b.branch}">${b.branch}</option>`).join('');
}
async function loadSubjects(){
    const p=new URLSearchParams();
    if($('branchFilter').value)p.set('branch',$('branchFilter').value);
    if($('yearFilter').value)p.set('year',$('yearFilter').value);
    const d=await fetch(`${API}/subjects?${p}`).then(r=>r.json());
    if(Array.isArray(d))$('subjectFilter').innerHTML='<option value="">All Subjects</option>'+d.map(s=>`<option value="${s.id}">${s.name}</option>`).join('');
}
async function loadFiles(){
    $('loading').classList.remove('hidden');$('resultsGrid').innerHTML='';$('noResults').classList.add('hidden');
    const p=new URLSearchParams({page,limit:12});
    if($('searchInput').value)p.set('q',$('searchInput').value);
    if($('branchFilter').value)p.set('branch',$('branchFilter').value);
    if($('yearFilter').value)p.set('year',$('yearFilter').value);
    if($('subjectFilter').value)p.set('subject_id',$('subjectFilter').value);
    if($('typeFilter').value)p.set('file_type',$('typeFilter').value);
    const d=await fetch(`${API}/files?${p}`).then(r=>r.json());
    $('loading').classList.add('hidden');
    if(d.files?.length>0){
        $('resultsGrid').innerHTML=d.files.map(f=>`<div class="card file-card" data-id="${f.id}"><div class="file-card-header"><span class="file-type ${f.file_type}">${f.file_type.toUpperCase()}</span><h3 class="file-card-title">${esc(f.title)}</h3></div><div class="file-card-body"><div class="file-card-meta"><span>Ì≥ö ${esc(f.subject_name||'N/A')}</span><span>Ìæì Year ${f.year}</span><span>ÌøõÔ∏è ${esc(f.branch)}</span></div></div><div class="file-card-footer"><span>${formatDate(f.uploaded_at)}</span><span>Ì≥• ${f.download_count||0}</span></div></div>`).join('');
        $('resultsGrid').querySelectorAll('.file-card').forEach(c=>{c.onclick=()=>openPreview(c.dataset.id);});
        totalPages=d.pages||1;
        if(totalPages>1){$('pagination').classList.remove('hidden');$('pageInfo').textContent=`Page ${page} of ${totalPages}`;$('prevPage').disabled=page<=1;$('nextPage').disabled=page>=totalPages;}else{$('pagination').classList.add('hidden');}
        $('resultsCount').textContent=`${d.total} resources`;
    }else{$('noResults').classList.remove('hidden');$('pagination').classList.add('hidden');$('resultsCount').textContent='';}
}
async function openPreview(id){
    currentFileId=id;const f=await fetch(`${API}/files/${id}`).then(r=>r.json());
    if(f.error)return alert('Not found');
    $('modalTitle').textContent=f.title;
    $('fileDetails').innerHTML=`<p><strong>Subject:</strong> ${esc(f.subject_name||'N/A')}</p><p><strong>Type:</strong> ${f.file_type} | <strong>Branch:</strong> ${esc(f.branch)} | <strong>Year:</strong> ${f.year}</p><p><strong>Teacher:</strong> ${esc(f.teacher_name||'N/A')}</p>${f.description?`<p><strong>Description:</strong> ${esc(f.description)}</p>`:''}`;
    if(f.mime_type==='application/pdf')$('previewContainer').innerHTML=`<iframe src="${API}/files/${id}/preview"></iframe>`;
    else if(f.mime_type?.startsWith('image/'))$('previewContainer').innerHTML=`<img src="${API}/files/${id}/preview">`;
    else $('previewContainer').innerHTML='<p>Preview not available</p>';
    $('modal').classList.remove('hidden');document.body.style.overflow='hidden';
}
function closeModal(){$('modal').classList.add('hidden');document.body.style.overflow='';currentFileId=null;}
function formatDate(d){return new Date(d).toLocaleDateString('en-IN',{year:'numeric',month:'short',day:'numeric'});}
function esc(s){if(!s)return'';const d=document.createElement('div');d.textContent=s;return d.innerHTML;}
