(()=>{
 const form=document.querySelector('[data-submission-form]');
 if(!form)return;
 const submitButton=form.querySelector('[data-submit-project]');
 const csrf=form.querySelector('[name="_token"]').value;
 const MAX_SIZE=500*1024*1024,CHUNK_SIZE=5*1024*1024;
 let uploading=0;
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
 const busy=change=>{uploading+=change;submitButton.disabled=uploading>0;submitButton.textContent=uploading?'Đang tải file...':'Nộp bài'};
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
  const bar=row.querySelector('i'),percent=row.querySelector('[data-percent]'),status=row.querySelector('[data-upload-status]');
  busy(1);
  try{
   let result;
   for(let index=0;index<total;index++){
    const start=index*CHUNK_SIZE,chunk=file.slice(start,Math.min(start+CHUNK_SIZE,file.size)),data=new FormData();
    data.append('upload_id',id);data.append('chunk',chunk,file.name+'.part');data.append('chunk_index',index);data.append('total_chunks',total);
    data.append('file_name',file.name);data.append('file_size',file.size);data.append('mime_type',file.type||'application/octet-stream');data.append('kind',kind);
    result=await request(data,loaded=>{const value=Math.min(99,Math.round(((index+loaded/Math.max(chunk.size,1))/total)*100));bar.style.width=value+'%';percent.textContent=value+'%'});
   }
   bar.style.width='100%';percent.textContent='100%';status.textContent='Đã tải lên';row.classList.add('success');return result.token;
  }catch(error){status.textContent=error.message;row.classList.add('error');throw error}finally{busy(-1)}
 };
 document.querySelectorAll('[data-uploader]').forEach(box=>{
  const input=box.querySelector('input[type="file"]'),button=box.querySelector('[data-upload-button]'),queue=box.querySelector('[data-upload-queue]'),kind=box.dataset.kind,max=+box.dataset.maxFiles;
  const rejectLarge=()=>{const file=[...input.files].find(item=>item.size>MAX_SIZE);if(!file)return false;alert(`File “${file.name}” vượt quá 500MB. Vui lòng chọn file nhỏ hơn hoặc bằng 500MB.`);input.value='';return true};
  input.addEventListener('change',rejectLarge);
  button.addEventListener('click',async()=>{
   const files=[...input.files];if(!files.length){input.click();return}if(rejectLarge())return;if(files.length>max){alert(`Chỉ được chọn tối đa ${max} file.`);return}
   button.disabled=true;
   for(const file of files){
    const row=document.createElement('div');row.className='upload-item';row.innerHTML='<div class="upload-file-info"><strong></strong><small></small></div><div class="upload-progress"><i></i></div><b data-percent>0%</b><span data-upload-status>Đang chuẩn bị...</span>';
    row.prepend(preview(file,kind));row.querySelector('strong').textContent=file.name;row.querySelector('.upload-file-info small').textContent=sizeText(file.size);queue.append(row);
    try{const token=await upload(file,kind,row);if(kind==='team_image')box.querySelector('[name="team_image_token"]').value=token;else{const hidden=document.createElement('input');hidden.type='hidden';hidden.name=kind==='project_image'?'project_image_tokens[]':'document_tokens[]';hidden.value=token;box.querySelector('[data-upload-tokens]').append(hidden)}}catch(e){}
   }
   input.value='';button.disabled=false;
  });
 });
 form.addEventListener('submit',event=>{if(uploading){event.preventDefault();alert('Vui lòng chờ các file tải lên hoàn tất.')}else if(!form.querySelector('[name="team_image_token"]').value){event.preventDefault();alert('Vui lòng chọn và tải lên hình ảnh đội thi trước khi nộp bài.')}});
})();
