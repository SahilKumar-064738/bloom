const API='/api';const $=id=>document.getElementById(id);let filesPage=1,allFiles=[];

(async()=>{
    const r=await fetch(`${API}/admin/session`);const d=await r.json();
    if(!d.authenticated){location.href='/admin-login.html';return;}
    $('adminName').textContent=d.admin.name;init();
})();

function init(){
    document.querySelectorAll('.nav-item').forEach(item=>{
        item.onclick=e=>{e.preventDefault();
            document.querySelectorAll('.nav-item').forEach(i=>i.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
            item.classList.add('active');$(`${item.dataset.tab}Tab`).classList.add('active');
            if(item.dataset.tab==='files')loadFiles();
            if(item.dataset.tab==='subjects')loadSubjects();
            if(item.dataset.tab==='audit')loadAudit();
        };
    });
    $('logoutBtn').onclick=async()=>{await fetch(`${API}/admin/logout`,{method:'POST'});location.href='/admin-login.html';};
    $('uploadForm').onsubmit=async e=>{
        e.preventDefault();const form=new FormData(e.target);const btn=e.target.querySelector('button');
        btn.disabled=true;btn.textContent='Uploading...';
        try{const r=await fetch(`${API}/admin/files`,{method:'POST',body:form});const d=await r.json();
            if(d.success){showAlert('Uploaded!','success');e.target.reset();}else{showAlert(d.error||'Failed','error');}
        }catch(e){showAlert('Error','error');}
        btn.disabled=false;btn.textContent='Ì≥§ Upload';
    };
    loadUploadSubjects();
    $('uploadBranch').onchange=loadUploadSubjects;
    $('uploadYear').onchange=loadUploadSubjects;
    let t;$('filesSearch').oninput=()=>{clearTimeout(t);t=setTimeout(()=>{filesPage=1;loadFiles();},300);};
    $('closeEditModal').onclick=()=>$('editModal').classList.add('hidden');
    $('cancelEdit').onclick=()=>$('editModal').classList.add('hidden');
    $('editModal').querySelector('.modal-overlay').onclick=()=>$('editModal').classList.add('hidden');
    $('saveEdit').onclick=saveFileEdit;
    $('addSubjectBtn').onclick=()=>openSubjectModal();
    $('closeSubjectModal').onclick=()=>$('subjectModal').classList.add('hidden');
    $('cancelSubject').onclick=()=>$('subjectModal').classList.add('hidden');
    $('subjectModal').querySelector('.modal-overlay').onclick=()=>$('subjectModal').classList.add('hidden');
    $('saveSubject').onclick=saveSubject;
}

async function loadUploadSubjects(){
    const p=new URLSearchParams();
    if($('uploadBranch').value)p.set('branch',$('uploadBranch').value);
    if($('uploadYear').value)p.set('year',$('uploadYear').value);
    const d=await fetch(`${API}/subjects?${p}`).then(r=>r.json());
    $('uploadSubject').innerHTML='<option value="">Select</option>'+(d||[]).map(s=>`<option value="${s.id}">${s.name}</option>`).join('');
}

async function loadFiles(){
    const p=new URLSearchParams({page:filesPage,limit:20});
    if($('filesSearch').value)p.set('q',$('filesSearch').value);
    const d=await fetch(`${API}/admin/files?${p}`).then(r=>r.json());
    allFiles=d.files||[];
    $('filesTable').innerHTML=allFiles.map(f=>`<tr><td>${esc(f.title)}</td><td><span class="file-type ${f.file_type}">${f.file_type}</span></td><td>${esc(f.branch)}</td><td>${f.year}</td><td><span class="badge ${f.is_approved?'badge-success':'badge-warning'}">${f.is_approved?'Approved':'Pending'}</span></td><td><button class="btn btn-secondary" onclick="editFile('${f.id}')">Edit</button> <button class="btn btn-danger" onclick="deleteFile('${f.id}')">Delete</button></td></tr>`).join('')||'<tr><td colspan="6">No files</td></tr>';
    $('filesPagination').innerHTML=d.pages>1?`<button class="btn btn-secondary" onclick="filesPage--;loadFiles();" ${filesPage<=1?'disabled':''}>‚Üê Prev</button><span>Page ${filesPage} of ${d.pages}</span><button class="btn btn-secondary" onclick="filesPage++;loadFiles();" ${filesPage>=d.pages?'disabled':''}>Next ‚Üí</button>`:'';
}

function editFile(id){
    const f=allFiles.find(x=>x.id===id);if(!f)return;
    $('editId').value=id;$('editTitle').value=f.title;$('editBranch').value=f.branch;$('editYear').value=f.year;$('editTeacher').value=f.teacher_name||'';$('editDesc').value=f.description||'';$('editApproved').checked=f.is_approved;
    $('editModal').classList.remove('hidden');
}

async function saveFileEdit(){
    const id=$('editId').value;
    const d={title:$('editTitle').value,branch:$('editBranch').value,year:parseInt($('editYear').value),teacher_name:$('editTeacher').value,description:$('editDesc').value,is_approved:$('editApproved').checked};
    const r=await fetch(`${API}/admin/files/${id}`,{method:'PATCH',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});
    const res=await r.json();
    if(res.success){showAlert('Updated','success');$('editModal').classList.add('hidden');loadFiles();}else{showAlert(res.error,'error');}
}

async function deleteFile(id){
    if(!confirm('Delete?'))return;
    const r=await fetch(`${API}/admin/files/${id}`,{method:'DELETE'});const d=await r.json();
    if(d.success){showAlert('Deleted','success');loadFiles();}else{showAlert(d.error,'error');}
}

async function loadSubjects(){
    const d=await fetch(`${API}/admin/subjects`).then(r=>r.json());
    $('subjectsTable').innerHTML=(d||[]).map(s=>`<tr><td>${esc(s.name)}</td><td>${esc(s.code||'-')}</td><td>${esc(s.branch)}</td><td>${s.year}</td><td>${s.semester||'-'}</td><td><button class="btn btn-secondary" onclick='editSubject(${JSON.stringify(s).replace(/'/g,"&#39;")})'>Edit</button> <button class="btn btn-danger" onclick="deleteSubject('${s.id}')">Delete</button></td></tr>`).join('')||'<tr><td colspan="6">No subjects</td></tr>';
}

function openSubjectModal(s=null){
    $('subjectModalTitle').textContent=s?'Edit Subject':'Add Subject';
    $('subjectId').value=s?.id||'';$('subjectName').value=s?.name||'';$('subjectCode').value=s?.code||'';$('subjectBranch').value=s?.branch||'';$('subjectYear').value=s?.year||'';$('subjectSemester').value=s?.semester||'';
    $('subjectModal').classList.remove('hidden');
}
function editSubject(s){openSubjectModal(s);}

async function saveSubject(){
    const id=$('subjectId').value;
    const d={name:$('subjectName').value,code:$('subjectCode').value,branch:$('subjectBranch').value,year:parseInt($('subjectYear').value),semester:$('subjectSemester').value?parseInt($('subjectSemester').value):null};
    const url=id?`${API}/admin/subjects/${id}`:`${API}/admin/subjects`;
    const r=await fetch(url,{method:id?'PATCH':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)});
    const res=await r.json();
    if(res.success){showAlert('Saved','success');$('subjectModal').classList.add('hidden');loadSubjects();}else{showAlert(res.error,'error');}
}

async function deleteSubject(id){
    if(!confirm('Delete?'))return;
    const r=await fetch(`${API}/admin/subjects/${id}`,{method:'DELETE'});const d=await r.json();
    if(d.success){showAlert('Deleted','success');loadSubjects();}else{showAlert(d.error,'error');}
}

async function loadAudit(){
    const d=await fetch(`${API}/admin/audit?limit=50`).then(r=>r.json());
    $('auditTable').innerHTML=(d.logs||[]).map(l=>`<tr><td>${new Date(l.created_at).toLocaleString()}</td><td>${esc(l.actor_email)}</td><td>${esc(l.action)}</td><td>${l.details?JSON.stringify(l.details):'-'}</td></tr>`).join('')||'<tr><td colspan="4">No logs</td></tr>';
}

function showAlert(msg,type){$('alert').innerHTML=`<div class="alert alert-${type}">${msg}</div>`;setTimeout(()=>$('alert').innerHTML='',5000);}
function esc(s){if(!s)return'';const d=document.createElement('div');d.textContent=s;return d.innerHTML;}
