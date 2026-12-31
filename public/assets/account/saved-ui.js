(() => {
 const root=document.querySelector('#hrzAccount .ha-saved');
 if(!root || root.dataset.uiMounted || typeof HTMLDialogElement==='undefined' || !HTMLDialogElement.prototype.showModal) return;
 root.dataset.uiMounted='1';
 let contextId = 0;
 for(const details of root.querySelectorAll('.ha-saved-add,.ha-saved-actions details')) {
  const summary=details.querySelector('summary'), form=details.querySelector('form');
  if(!summary || !form) continue;
  const dialog=document.createElement('dialog'); dialog.className='ha-saved-dialog'; dialog.dataset.lenisPrevent='';
  const head=document.createElement('div'); head.className='ha-saved-dialog-head';
  const title=document.createElement('h2'); const close=document.createElement('button'); close.type='button'; close.textContent='×';
  head.append(title,close); dialog.append(head); details.after(dialog);
  const cancel = form.querySelector('[data-saved-cancel]');
  const context = form.querySelector('.ha-saved-context, [role="alert"]');
  if (context) {
   context.id = 'haSavedContext-' + ++contextId;
   dialog.setAttribute('aria-describedby', context.id);
  }
  summary.setAttribute('aria-haspopup', 'dialog');
  const open = () => {
   title.textContent = summary.textContent.trim();
   dialog.setAttribute('aria-label', title.textContent);
   close.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Close' : 'Tutup');
   dialog.append(form);
   try {
    dialog.showModal();
    dialog.scrollTop = 0;
    if (cancel) cancel.hidden = false;
   } catch {
    details.append(form);
    details.open = true;
    if (cancel) cancel.hidden = true;
   }
  };
  cancel?.addEventListener('click', () => dialog.close());
  summary.addEventListener('click',e=>{e.preventDefault();open();});
  close.addEventListener('click',()=>dialog.close());
  dialog.addEventListener('close',()=>{details.append(form);details.open=false;summary.focus();});
  if(details.open) open();
 }
})();
