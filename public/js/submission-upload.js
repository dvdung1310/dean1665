(()=>{
 const form=document.querySelector('[data-submission-form]');
 if(!form)return;
 const submitButton=form.querySelector('[data-submit-project]');
 const draftButton=form.querySelector('[data-save-draft]');
 const editing=form.hasAttribute('data-edit-submission');
 const submitLabel=submitButton.textContent;
 const submissionProgress=document.querySelector('[data-submission-progress]');
 let submitting=false;
 const csrf=form.querySelector('[name="_token"]').value;
 const CHUNK_SIZE=5*1024*1024;
 let uploading=0;
 const errorMessage=field=>{if(field.validity.customError)return field.validationMessage;if(field.validity.valueMissing)return field.tagName==='SELECT'?'Vui lòng chọn mục này.':'Vui lòng nhập mục này.';if(field.validity.typeMismatch)return 'Email không hợp lệ.';if(field.validity.patternMismatch)return field.type==='tel'?'SĐT gồm 10 số, bắt đầu bằng 0.':'Giá trị không hợp lệ.';if(field.validity.tooLong)return 'Nội dung vượt quá độ dài cho phép.';return 'Vui lòng kiểm tra lại.'};
 const errorHost=field=>field.type==='hidden'?field.closest('[data-uploader]'):field.closest('label')||field.parentElement;
 const clearFieldError=field=>{const host=errorHost(field);host?.querySelector(':scope > .field-error')?.remove();field.removeAttribute('aria-invalid')};
 const showFieldError=(field,message)=>{clearFieldError(field);const error=document.createElement('span');error.className='field-error';error.textContent=message;const host=errorHost(field);if(field.type==='hidden'&&host?.firstElementChild)host.firstElementChild.after(error);else host?.append(error);field.setAttribute('aria-invalid','true')};
 const validateSubmission=()=>{let first=null;form.querySelectorAll('input:not([type="file"]),select,textarea').forEach(field=>{clearFieldError(field);if(['team_image_token','registration_letter_token','explanation_token','video_token'].includes(field.name)){if(!field.value&&!field.dataset.saved){showFieldError(field,'Vui lòng tải lên tệp bắt buộc.');first??=field}return}if(!field.checkValidity()){showFieldError(field,errorMessage(field));first??=field}});if(!first)return true;const step=first.closest('[data-step]');if(step&&window.showSubmissionStep)window.showSubmissionStep(+step.dataset.step);setTimeout(()=>{const target=first.type==='hidden'?first.closest('[data-uploader]')?.querySelector('input[type="file"]'):first;target?.focus();target?.scrollIntoView({behavior:'smooth',block:'center'})},50);return false};
 form.querySelectorAll('input,select,textarea').forEach(field=>{field.addEventListener('input',()=>{if(field.type!=='hidden'&&field.checkValidity())clearFieldError(field)});field.addEventListener('change',()=>{if(field.type!=='hidden'&&field.checkValidity())clearFieldError(field)})});
 const sizeText=size=>size>=1048576?`${(size/1048576).toFixed(1)} MB`:`${Math.ceil(size/1024)} KB`;
 const preview=(file,kind)=>{
  const box=document.createElement('div');box.className='upload-preview';
  if(file.type.startsWith('image/')){const image=document.createElement('img');image.src=URL.createObjectURL(file);image.alt=file.name;image.onload=()=>URL.revokeObjectURL(image.src);box.append(image);return box}
  const extension=(file.name.split('.').pop()||'').toLowerCase();let icon='fa-file',label='TỆP';
  if(file.type.startsWith('video/')||['mp4','mov','avi','mkv','webm'].includes(extension)){icon='fa-file-video';label='VIDEO'}
  else if(file.type==='application/pdf'||extension==='pdf'){icon='fa-file-pdf';label='PDF'}
  else if(['doc','docx'].includes(extension)||file.type.includes('word')){icon='fa-file-word';label='WORD'}
  const symbol=document.createElement('i');symbol.className=`fa-solid ${icon}`;const text=document.createElement('small');text.textContent=label;box.append(symbol,text);return box;
 };
 const busy=change=>{uploading+=change;submitButton.disabled=uploading>0;if(draftButton)draftButton.disabled=uploading>0;submitButton.textContent=uploading?'Đang tải file...':submitLabel};
 const request=(data,progress)=>new Promise((resolve,reject)=>{
  const xhr=new XMLHttpRequest();
  xhr.open('POST',form.dataset.uploadUrl);
  xhr.setRequestHeader('X-CSRF-TOKEN',csrf);
  xhr.setRequestHeader('Accept','application/json');
  xhr.upload.onprogress=e=>e.lengthComputable&&progress(e.loaded,e.total);
  xhr.onload=()=>{let body={};try{body=JSON.parse(xhr.responseText)}catch(e){}if(xhr.status>=200&&xhr.status<300)resolve(body);else reject(new Error(body.message||Object.values(body.errors||{}).flat()[0]||'Tải file không thành công.'))};
  xhr.onerror=()=>reject(new Error('Mất kết nối khi tải file.'));
  xhr.send(data);
 });
 const upload=async(file,kind,row)=>{
  const total=Math.ceil(file.size/CHUNK_SIZE)||1,id=crypto.randomUUID();
  const bar=row.querySelector('.upload-progress i'),percent=row.querySelector('[data-percent]'),status=row.querySelector('[data-upload-status]');
  busy(1);
  try{
   let result;
   for(let index=0;index<total;index++){
    const start=index*CHUNK_SIZE,chunk=file.slice(start,Math.min(start+CHUNK_SIZE,file.size)),data=new FormData();
    data.append('upload_id',id);data.append('chunk',chunk,file.name+'.part');data.append('chunk_index',index);data.append('total_chunks',total);
    data.append('file_name',file.name);data.append('file_size',file.size);data.append('mime_type',file.type||'application/octet-stream');data.append('kind',kind);
    result=await request(data,loaded=>{const value=Math.min(99,Math.round(((index+loaded/Math.max(chunk.size,1))/total)*100));bar.style.width=value+'%';percent.textContent=value+'%'});
   }
   bar.style.width='100%';percent.textContent='100%';status.textContent='Hoàn thành';row.classList.add('success');return result.token;
  }catch(error){status.textContent=error.message;row.classList.add('error');throw error}finally{busy(-1)}
 };
 document.querySelectorAll('[data-uploader]').forEach(box=>{
  const input=box.querySelector('input[type="file"]'),button=box.querySelector('[data-upload-button]'),queue=box.querySelector('[data-upload-queue]'),kind=box.dataset.kind,max=+box.dataset.maxFiles;
  const teamPreview=kind==='team_image'?box.querySelector('[data-team-image-preview]'):null;
  const projectPreviews=kind==='project_image'?box.querySelector('[data-project-image-previews]'):null;
  const documentPreviews=box.querySelector('[data-document-previews]');
  const gallery=box.querySelector('.edit-project-gallery');
  box.querySelectorAll('[data-discard-restored-upload]').forEach(button=>button.addEventListener('click',()=>{
   if (max===1) box.querySelector(`[name="${kind}_token"]`).value='';
   button.parentElement.remove();
  }));
  let teamPreviewUrl='';
  let projectPendingPreviews=[];
  let projectPendingUrls=[];
  let documentPendingPreviews=[];
  const clearTeamPreview=()=>{if(!teamPreview)return;if(teamPreviewUrl)URL.revokeObjectURL(teamPreviewUrl);teamPreviewUrl='';teamPreview.hidden=true;teamPreview.classList.remove('success','error');teamPreview.querySelector('.project-upload-overlay')?.remove();teamPreview.querySelector('[data-remove-new-upload]')?.remove();teamPreview.querySelector('img').removeAttribute('src');teamPreview.querySelector('figcaption').textContent=''};
  const showTeamPreview=file=>{if(!teamPreview)return;clearTeamPreview();teamPreviewUrl=URL.createObjectURL(file);teamPreview.querySelector('img').src=teamPreviewUrl;teamPreview.querySelector('figcaption').textContent=file.name;teamPreview.hidden=false};
  const clearPendingProjectPreviews=()=>{if(!projectPreviews)return;projectPendingUrls.forEach(url=>URL.revokeObjectURL(url));projectPendingUrls=[];projectPendingPreviews.forEach(figure=>figure.remove());projectPendingPreviews=[];projectPreviews.hidden=!projectPreviews.children.length};
  const showProjectPreviews=files=>{if(!projectPreviews)return;clearPendingProjectPreviews();projectPendingPreviews=files.map(file=>{const url=URL.createObjectURL(file),figure=document.createElement('figure'),image=document.createElement('img'),caption=document.createElement('figcaption');projectPendingUrls.push(url);image.src=url;image.alt=file.name;image.onload=()=>URL.revokeObjectURL(url);caption.textContent=file.name;figure.append(image,caption);projectPreviews.append(figure);return figure});projectPreviews.hidden=!projectPreviews.children.length};
  const clearPendingDocumentPreviews=()=>{if(!documentPreviews)return;documentPendingPreviews.forEach(figure=>figure.remove());documentPendingPreviews=[];documentPreviews.hidden=!documentPreviews.children.length};
  const showDocumentPreviews=files=>{if(!documentPreviews)return;clearPendingDocumentPreviews();if(max===1)[...documentPreviews.children].filter(item=>item.classList.contains('error')).forEach(item=>item.remove());documentPendingPreviews=files.map(file=>{const figure=document.createElement('figure'),visual=preview(file,kind),caption=document.createElement('figcaption');visual.classList.add('document-preview-visual');caption.textContent=file.name;figure.append(visual,caption);documentPreviews.append(figure);return figure});documentPreviews.hidden=!documentPreviews.children.length};
  const rejectLarge=()=>{
   const limits={explanation:20,registration_letter:50,video:500};
   const maxSize=kind==='evidence'?Number(box.dataset.maxTotal||50*1024*1024):(limits[kind]||500)*1024*1024;
   const file=[...input.files].find(item=>item.size>maxSize);
   if(!file)return false;
   input.value='';
   clearTeamPreview();
   clearPendingProjectPreviews();
   clearPendingDocumentPreviews();
   showFieldError(input,`Tệp “${file.name}” vượt quá ${maxSize/1048576} MB.`);
   errorHost(input)?.querySelector(':scope > .field-error')?.setAttribute('role','alert');
   return true;
  };
  const checkVideo=file=>new Promise(resolve=>{const url=URL.createObjectURL(file),video=document.createElement('video');video.preload='metadata';const done=valid=>{URL.revokeObjectURL(url);resolve(valid)};video.onloadedmetadata=()=>done((!Number.isFinite(video.duration)||video.duration<=180)&&(!video.videoHeight||video.videoHeight>=720));video.onerror=()=>done(true);video.src=url});
  input.addEventListener('change',async()=>{
   const files=[...input.files];
   if(kind==='team_image'||kind==='project_image'){
    const accepted=input.accept.split(',').map(value=>value.trim().toLowerCase());
    if(files.some(file=>!accepted.some(extension=>file.name.toLowerCase().endsWith(extension)))){
     input.value='';
     showFieldError(input,'Ảnh phải có định dạng JPG, JPEG, PNG, WEBP hoặc GIF.');
     errorHost(input)?.querySelector(':scope > .field-error')?.setAttribute('role','alert');
     return;
    }
   }
   if(rejectLarge())return;
   const formats={registration_letter:['pdf'],explanation:['pdf'],video:['mp4'],evidence:['pdf','jpg','jpeg','png','mp4']};
   if(formats[kind]&&files.some(file=>!formats[kind].includes(file.name.split('.').pop().toLowerCase()))){input.value='';showFieldError(input,'Định dạng tệp không đúng yêu cầu.');return}
   if(kind==='video'&&files[0]&&!await checkVideo(files[0])){input.value='';showFieldError(input,'Video phải đọc được metadata, dài tối đa 3 phút và cao tối thiểu 720px.');return}
   if (gallery && teamPreview?.querySelector('[data-remove-new-upload]')) {
    box.querySelector('[name="team_image_token"]').value='';
   }
   if(teamPreview){if(files[0])showTeamPreview(files[0]);else clearTeamPreview()}
   if(projectPreviews&&files.length)showProjectPreviews(files);
   if(documentPreviews&&files.length)showDocumentPreviews(files);
   if(!button&&files.length)void startUpload(files);
  });
  const addRemoveButton=(row,onRemove)=>{
   if (!row) return;
   row.querySelector('[data-remove-new-upload]')?.remove();
   const remove=document.createElement('button');
   remove.type='button';
   remove.dataset.removeNewUpload='';
   remove.className=gallery?'edit-image-action':'upload-item-remove';
   if(!gallery)remove.style.cssText='margin-left:8px;padding:6px 9px;border:1px solid #fecaca;border-radius:6px;background:#fff1f1;color:#b42318;cursor:pointer';
   const label=row.classList.contains('error')?'Xóa tệp lỗi':(projectPreviews||teamPreview?'Bỏ ảnh mới':'Xóa tệp');
   remove.setAttribute('aria-label',label);
   remove.title=label;
   const icon=document.createElement('i');
   icon.className='fa-regular fa-trash-can';
   icon.setAttribute('aria-hidden','true');
   remove.append(icon);
   remove.onclick=()=>{
    onRemove();
    if (kind==='team_image') clearTeamPreview();
    else row.remove();
    for (const previews of [projectPreviews,documentPreviews]) if (previews) previews.hidden=!previews.children.length;
   };
   row.append(remove);
  };
  const startUpload=async files=>{
   const multiple=kind==='evidence'||kind==='project_image';
   const uploadedCount=multiple?box.querySelectorAll('[data-upload-tokens] input').length:0;
   const existingCount=editing&&multiple?box.querySelectorAll('[data-existing-upload] input:not(:checked)').length:0;
   if(files.length+uploadedCount+existingCount>max){
    if(!button){
     input.value='';
     clearPendingProjectPreviews();
     clearPendingDocumentPreviews();
     showFieldError(input,`Chỉ được giữ tối đa ${max} tệp.`);
    }else alert(`Chỉ được giữ tối đa ${max} tệp. Hãy đánh dấu xóa tệp cũ nếu cần.`);
    return;
   }
   if(kind==='evidence'&&box.dataset.maxTotal){
    const newSize=files.reduce((sum,file)=>sum+file.size,0)+[...box.querySelectorAll('[data-upload-tokens] input')].reduce((sum,input)=>sum+Number(input.dataset.fileSize||0),0);
    const existingSize=[...box.querySelectorAll('[data-existing-upload] input:not(:checked)')].reduce((sum,input)=>sum+Number(input.closest('[data-existing-upload]').dataset.fileSize||0),0);
    if(newSize+existingSize>Number(box.dataset.maxTotal)){input.value='';showFieldError(input,'Tổng dung lượng minh chứng vượt quá giới hạn của cuộc thi.');return}
   }
   if(button)button.disabled=true;
   input.disabled=true;
   for(const [index,file] of files.entries()){
    let row;
    if(projectPreviews||teamPreview||documentPreviews){
     row=projectPreviews?projectPendingPreviews[index]:documentPreviews?documentPendingPreviews[index]:teamPreview;
     row.querySelector('.project-upload-overlay')?.remove();
     const progress=document.createElement('div');progress.className='project-upload-overlay';progress.innerHTML='<div class="upload-progress"><i></i></div><div class="project-upload-meta"><b data-percent>0%</b><span data-upload-status>Đang chuẩn bị...</span></div>';row.append(progress);
    }else{
     row=document.createElement('div');row.className='upload-item';row.innerHTML='<div class="upload-file-info"><strong></strong><small></small></div><div class="upload-progress"><i></i></div><b data-percent>0%</b><span data-upload-status>Đang chuẩn bị...</span>';
     row.prepend(preview(file,kind));row.querySelector('strong').textContent=file.name;row.querySelector('.upload-file-info small').textContent=sizeText(file.size);queue.append(row);
    }
    try {
     const token=await upload(file,kind,row);
     let field;
     if (multiple) {
      field=document.createElement('input');
      field.type='hidden';
      field.name=kind==='project_image'?'project_image_tokens[]':'evidence_tokens[]';
      box.querySelector('[data-upload-tokens]').append(field);
     } else {
      field=box.querySelector(`[name="${kind}_token"]`);
      clearFieldError(field);
      if (['registration_letter','explanation','video'].includes(kind)) {
       const list=documentPreviews||queue;
       [...list.children].filter(item=>item!==row&&!item.hasAttribute('data-existing-upload')).forEach(item=>item.remove());
      }
     }
     field.value=token;
     field.dataset.fileSize=String(file.size);
     box.querySelector('[data-restored-single-upload]')?.remove();
     addRemoveButton(row,()=>{
      if (multiple) field.remove();
      else if (field.value===token) field.value='';
     });
    } catch(e) {
     addRemoveButton(row,()=>{});
    }
   }
   if(documentPreviews)documentPendingPreviews=[];
   if(kind==='project_image'){projectPendingPreviews=[];projectPendingUrls=[]}
   input.value='';
   if(button)button.disabled=false;
   input.disabled=false;
  };
  button?.addEventListener('click',()=>{
   const files=[...input.files];
   if(!files.length){input.click();return}
   if(!rejectLarge())void startUpload(files);
  });
 });
 submissionProgress?.addEventListener('cancel',event=>event.preventDefault());
 window.addEventListener('pageshow',()=>{
  if(!submitting)return;
  submitting=false;
  submissionProgress?.close();
  submitButton.disabled=false;
 });
 form.addEventListener('submit',event=>{
  const draft=event.submitter?.hasAttribute('data-save-draft');
  form.querySelector('input[name="status"]').value=draft?'draft':'submitted';
  if(submitting){event.preventDefault();return}
  if (uploading) {event.preventDefault();alert('Vui lòng chờ các file tải lên hoàn tất.');return}
  const pending=editing&&[...form.querySelectorAll('input[type="file"]')].find(input=>input.files.length);
  if (pending) {event.preventDefault();pending.focus();alert('Vui lòng bấm Tải lên cho tệp đã chọn trước khi lưu.');return}
  if (draft) {
   const officer=[...form.querySelectorAll('[name^="officer_"]')];
   const invalid=officer.find(field=>!field.checkValidity());
   if(invalid){event.preventDefault();invalid.reportValidity();}
  } else if (editing ? !form.reportValidity() : !validateSubmission()) event.preventDefault();
  if(event.defaultPrevented||!submissionProgress)return;
  submitting=true;
  submitButton.disabled=true;
  submissionProgress.showModal();
 });
})();
