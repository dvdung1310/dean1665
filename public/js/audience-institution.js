(() => {
 const audiencePicker = document.querySelector('[data-officer-audiences]');
 const audienceBoxes = [...audiencePicker.querySelectorAll('input[type="checkbox"]')];
 const projectAudienceField = document.querySelector('[data-project-audience-field]');
 const projectAudience = projectAudienceField?.querySelector('select');
 const provinceField=document.querySelector('[data-province-field]');
 const province=provinceField.querySelector('select');
 const field = document.querySelector('[data-institution-field]');
 const search = field.querySelector('#institution-search');
 const selected = field.querySelector('[name="institution_id"]');
 const list = field.querySelector('#institution-options');
 const empty = field.querySelector('[data-institution-empty]');
 const label = field.querySelector('[data-institution-label]');
 // GDĐH/GDNN: a school missing from the list can be added; it is created in the chosen province when the form is saved.
 const newName = field.querySelector('[name="new_institution_name"]');
 const newNote = field.querySelector('[data-institution-new-note]');
 const addBox = field.querySelector('[data-institution-add]');
 const addInput = addBox.querySelector('input');
 const provinceName = () => province.selectedOptions[0]?.value ? province.selectedOptions[0].textContent.trim() : '';
 const options = [...list.querySelectorAll('[data-institution-id]')];
 const checkedAudiences = () => audienceBoxes.filter(box => box.checked);
 const group = () => checkedAudiences()[0]?.dataset.institutionGroup || '';
 // B2: the project's audience is one of those chosen in B1; ask only when there is more than one.
 const syncProjectAudience = () => {
  if (!projectAudience) return;
  const ids = checkedAudiences().map(box => box.value);
  [...projectAudience.options].forEach(option => { if (option.value) option.hidden = option.disabled = !ids.includes(option.value); });
  if (!ids.includes(projectAudience.value)) projectAudience.value = '';
  if (ids.length === 1) projectAudience.value = ids[0];
  const ask = ids.length > 1;
  projectAudienceField.hidden = !ask;
  projectAudience.required = ask;
 };
 const normalize = value => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();

 const setOpen = open => {
  list.hidden = !open;
  search.setAttribute('aria-expanded', String(open));
 };
 const filter = query => {
  const term = normalize(query);
  options.forEach(option => { option.hidden = option.dataset.institutionGroup !== group() || (group()!=='school' && option.dataset.institutionParent!==province.value) || !normalize(option.textContent).includes(term); });
  empty.hidden = options.some(option => !option.hidden);
  const canAdd = group() !== 'school' && Boolean(province.value);
  addBox.hidden = !canAdd;
  addBox.querySelector('[data-institution-add-province]').textContent = provinceName();
  if (canAdd) addInput.value = query.trim();
  empty.textContent = canAdd ? 'Không tìm thấy trường phù hợp trong tỉnh thành này.' : options.some(option => option.dataset.institutionGroup === group())
   ? 'Không tìm thấy đơn vị phù hợp.' : 'Cuộc thi chưa cấu hình đơn vị cho khối này. Vui lòng liên hệ ban tổ chức.';
 };
 const validateSelection = () => search.setCustomValidity(
  search.required && !selected.value && !newName.value ? (group() === 'school' ? 'Vui lòng chọn tỉnh thành trong danh sách.' : 'Vui lòng chọn trường trong danh sách.') : ''
 );
 const showNew = () => {
  newNote.hidden = !newName.value;
  newNote.textContent = newName.value ? `Trường mới, sẽ được thêm vào ${provinceName()} khi bạn lưu thông tin.` : '';
 };
 const sync = () => {
  if (!group() || group() === 'school' || !province.value) newName.value = '';
  if (selected.value && !options.some(option => option.dataset.institutionId === selected.value && option.dataset.institutionGroup === group())) search.value = selected.value = '';
  restoreSaved();
  const required = Boolean(group());
  const higher=required&&group()!=='school';
  provinceField.hidden=!higher;
  province.disabled=!higher;
  province.required=higher;
  label.textContent = group() === 'school' ? 'Tỉnh thành *' : 'Tên trường *';
  search.placeholder = group() === 'school' ? 'Tìm và chọn tỉnh thành' : 'Tìm và chọn trường trong tỉnh thành';
  field.hidden = !required;
  search.disabled = !required || (higher&&!province.value);
  selected.disabled = !required;
  newName.disabled = !higher;
  search.required = required;
  if (!options.some(option => option.dataset.institutionId === selected.value && option.dataset.institutionGroup === group() && (!higher || option.dataset.institutionParent===province.value))) {
   selected.value = '';
   search.value = newName.value;
  }
  showNew();
  setOpen(false);
  validateSelection();
  fillSchools();
 };
 // GDĐH/GDNN: prefill the leader's and members' school with the chosen university; edits made by hand are kept.
 const schoolInputs = () => [document.querySelector('[name="leader_school"],[name="leader[school]"]'), ...document.querySelectorAll('[data-member-school]')].filter(Boolean);
 const chosenSchool = () => {
  if (group() === 'school') return '';
  if (!selected.value) return newName.value;
  return options.find(option => option.dataset.institutionId === selected.value)?.textContent.trim() || '';
 };
 function fillSchools() {
  const school = chosenSchool();
  schoolInputs().forEach(input => {
   const auto = input.dataset.autoSchool;
   if (input.value.trim() !== '' && input.value !== auto) return;
   input.value = school;
   if (school) input.dataset.autoSchool = school; else delete input.dataset.autoSchool;
  });
 }
 const memberList = document.querySelector('[data-pm-list]');
 if (memberList) new MutationObserver(fillSchools).observe(memberList, { childList: true });
 const saved = options.find(option => option.dataset.institutionId === selected.value);
 // Unit saved on the officer's account: re-select it whenever the chosen audience matches its group.
 const restoreSaved = () => {
  if (selected.value || newName.value || !saved || saved.dataset.institutionGroup !== group()) return;
  if (group() !== 'school') { if (province.value && province.value !== saved.dataset.institutionParent) return; province.value = saved.dataset.institutionParent; }
  selected.value = saved.dataset.institutionId;
  search.value = saved.textContent.trim();
 };
 if(saved?.dataset.institutionParent&&!province.value)province.value=saved.dataset.institutionParent;
 selected.value = saved?.dataset.institutionId || '';
 search.value = saved?.textContent.trim() || '';

 audiencePicker.addEventListener('change', event => {
  const box = event.target.closest('input[type="checkbox"]');
  // Only one institution group at a time: Tỉnh/Thành phố (THCS/THPT), GDĐH or GDNN.
  if (box?.checked) audienceBoxes.forEach(other => { if (other !== box && (other.dataset.institutionGroup || '') !== (box.dataset.institutionGroup || '')) other.checked = false; });
  syncProjectAudience();
  sync();
 });
 syncProjectAudience();
 province.addEventListener('change',()=>{selected.value='';newName.value='';search.value='';sync();});
 search.addEventListener('focus', () => { filter(selected.value ? '' : search.value); setOpen(true); });
 search.addEventListener('click', () => { if (list.hidden) { filter(selected.value ? '' : search.value); setOpen(true); } });
 search.addEventListener('input', () => {
  selected.value = '';
  newName.value = '';
  showNew();
  fillSchools();
  validateSelection();
  filter(search.value);
  setOpen(true);
 });
 search.addEventListener('keydown', event => {
  if (event.key === 'Enter' || event.key === 'ArrowDown') {
   event.preventDefault();
   if (list.hidden) { filter(selected.value ? '' : search.value); setOpen(true); }
   (options.find(option => !option.hidden) || (addBox.hidden ? null : addInput))?.focus();
  }
 });
 const choose = option => {
  selected.value = option?.dataset.institutionId || '';
  newName.value = option ? '' : addInput.value.trim().replace(/\s+/g, ' ');
  search.value = option?.textContent.trim() || newName.value;
  showNew();
  validateSelection();
  fillSchools();
  search.focus();
  setOpen(false);
  search.dispatchEvent(new Event('change', { bubbles: true }));
 };
 list.addEventListener('click', event => {
  const option = event.target.closest('[data-institution-id]');
  if (option) choose(option);
 });
 const addSchool = () => {
  const name = addInput.value.trim().replace(/\s+/g, ' ');
  addInput.setCustomValidity(name.length < 3 ? 'Vui lòng nhập tên trường (ít nhất 3 ký tự).' : '');
  if (!addInput.reportValidity()) return;
  // Already listed in this province: pick it instead of adding it twice.
  choose(options.find(option => option.dataset.institutionGroup === group() && option.dataset.institutionParent === province.value && normalize(option.textContent) === normalize(name)));
 };
 addBox.querySelector('button').addEventListener('click', addSchool);
 addInput.addEventListener('input', () => addInput.setCustomValidity(''));
 addInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addSchool(); } });
 field.addEventListener('keydown', event => {
  if (event.key === 'Escape' && !list.hidden) { search.focus(); setOpen(false); }
 });
 field.addEventListener('focusout', event => { if (!field.contains(event.relatedTarget)) setOpen(false); });
 sync();
})();
