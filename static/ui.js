// static/ui.js - lightweight modal popup utility
(function(){
  function ensureStyles(){
    if (document.getElementById('ccfd-ui-styles')) return;
    const css = `
    .ccfd-modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,0.45);display:flex;align-items:center;justify-content:center;z-index:9999}
    .ccfd-modal{background:#fff;min-width:320px;max-width:720px;border-radius:8px;padding:18px;box-shadow:0 6px 30px rgba(0,0,0,0.2);font-family:Segoe UI,Roboto,Arial, sans-serif}
    .ccfd-modal h4{margin:0 0 8px 0;font-size:16px}
    .ccfd-modal p{margin:0 0 12px 0;color:#333}
    .ccfd-modal .ccfd-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:12px}
    .ccfd-btn{padding:8px 12px;border-radius:6px;border:0;cursor:pointer}
    .ccfd-btn-primary{background:#2c3e50;color:#fff}
    .ccfd-btn-ghost{background:transparent;border:1px solid #ddd}
    .ccfd-icon-success{color:#2ecc71;margin-right:8px}
    .ccfd-icon-error{color:#e74c3c;margin-right:8px}
    `;
    const s = document.createElement('style'); s.id = 'ccfd-ui-styles'; s.appendChild(document.createTextNode(css)); document.head.appendChild(s);
  }

  function createModal(title, message, type){
    ensureStyles();
    const backdrop = document.createElement('div'); backdrop.className = 'ccfd-modal-backdrop';
    const modal = document.createElement('div'); modal.className = 'ccfd-modal';
    const h = document.createElement('h4');
    const icon = document.createElement('span'); icon.className = (type==='error')? 'ccfd-icon-error' : 'ccfd-icon-success';
    icon.innerHTML = (type==='error')? '✕' : '✔';
    h.appendChild(icon);
    h.appendChild(document.createTextNode(title || (type==='error'? 'Error':'Info')));
    const p = document.createElement('p'); p.innerText = message || '';
    const actions = document.createElement('div'); actions.className = 'ccfd-actions';
    const ok = document.createElement('button'); ok.className = 'ccfd-btn ccfd-btn-primary'; ok.innerText = 'OK';
    ok.onclick = function(){ document.body.removeChild(backdrop); };
    actions.appendChild(ok);
    modal.appendChild(h); modal.appendChild(p); modal.appendChild(actions);
    backdrop.appendChild(modal);
    return backdrop;
  }

  window.showPopup = function(title, message, type, allowHtml){
    try{
      const modal = createModal(title, '');
      const p = modal.querySelector('.ccfd-modal p');
      if (allowHtml) p.innerHTML = message || '';
      else p.innerText = message || '';
      if (type) {
        const icon = modal.querySelector('h4 span');
        icon.className = (type==='error')? 'ccfd-icon-error' : 'ccfd-icon-success';
        icon.innerHTML = (type==='error')? '✕' : '✔';
      }
      document.body.appendChild(modal);
    }catch(e){
      alert((title? title + ': ':'') + (message|| ''));
    }
  };
})();
