<style>
.mahline-password-control{display:flex;align-items:center;gap:8px;width:100%;min-width:0}
.mahline-password-control>input{flex:1 1 auto;min-width:0}
.mahline-password-toggle{display:inline-grid;flex:0 0 38px;width:38px;height:38px;min-height:38px;margin:0;padding:0;place-items:center;align-self:center;box-sizing:border-box;border:0;border-radius:8px;background:transparent;color:#718078;line-height:1;cursor:pointer;appearance:none;-webkit-appearance:none}
.mahline-password-toggle:hover{background:#eaf2ed;color:#173f35}
.mahline-password-toggle:focus-visible{outline:3px solid #c9a66b;outline-offset:2px}
.mahline-password-toggle svg{width:20px;height:20px}
.mahline-password-guidance{display:grid;gap:7px;margin:9px 0 0;padding:12px 14px;border:1px solid #e3e8e4;border-radius:9px;background:#f8faf8;font-size:12px}
.mahline-password-guidance[hidden]{display:none}
.mahline-password-meter{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#68756d}
.mahline-password-rules{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:5px 12px;margin:0;padding:0;list-style:none}
.mahline-password-rule{display:flex;align-items:center;gap:7px;color:#78827c}
.mahline-password-rule::before{content:'○';font-weight:700}
.mahline-password-rule.is-valid{color:#216447}
.mahline-password-rule.is-valid::before{content:'✓'}
.mahline-password-rule.is-invalid{color:#a62d36}
.mahline-password-rule.is-invalid::before{content:'×'}
@media(prefers-reduced-motion:no-preference){.mahline-password-rule{transition:color .15s ease}}
</style>
<script>
function initMahlinePasswordEnhancements(){
 if(document.documentElement.dataset.mahlinePasswordEnhancementsReady==='true') return;
 document.documentElement.dataset.mahlinePasswordEnhancementsReady='true';
 const locale=(document.documentElement.lang||'fr').split('-')[0];
 const words={
  fr:{show:'Afficher le mot de passe',hide:'Masquer le mot de passe',count:'Caractères',length:'12 caractères minimum',max:'128 caractères maximum',upper:'Une lettre majuscule',lower:'Une lettre minuscule',digit:'Un chiffre',special:'Un caractère spécial'},
  en:{show:'Show password',hide:'Hide password',count:'Characters',length:'At least 12 characters',max:'Maximum 128 characters',upper:'One uppercase letter',lower:'One lowercase letter',digit:'One number',special:'One special character'},
  ar:{show:'إظهار كلمة المرور',hide:'إخفاء كلمة المرور',count:'عدد الأحرف',length:'12 حرفاً على الأقل',max:'128 حرفاً كحد أقصى',upper:'حرف كبير واحد',lower:'حرف صغير واحد',digit:'رقم واحد',special:'رمز خاص واحد'}
 }[locale]||{show:'Afficher le mot de passe',hide:'Masquer le mot de passe',count:'Caractères',length:'12 caractères minimum',max:'128 caractères maximum',upper:'Une lettre majuscule',lower:'Une lettre minuscule',digit:'Un chiffre',special:'Un caractère spécial'};
 const eye='<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/></svg>';
 const eyeOff='<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 3l18 18M10.6 5.7A10.8 10.8 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.1 3.8M6.2 6.3C3.8 8 2.5 12 2.5 12S6 18.5 12 18.5c1 0 1.9-.2 2.7-.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>';
 document.querySelectorAll('input[type="password"]').forEach(function(input){
  if(!input.id) input.id='mahline-password-'+Math.random().toString(36).slice(2,10);
  let control=input.closest('.mahline-password-control');
  if(!control){
   if(input.parentElement&&input.parentElement.classList.contains('input-wrapper')){
    control=input.parentElement;control.classList.add('mahline-password-control');
   }else{
    control=document.createElement('div');control.className='mahline-password-control';
    input.parentNode.insertBefore(control,input);control.appendChild(input);
   }
  }
  let toggle=control.querySelector('[data-password-toggle],.mahline-password-toggle');
  if(!toggle){
   toggle=document.createElement('button');toggle.type='button';toggle.className='mahline-password-toggle';toggle.setAttribute('aria-controls',input.id);toggle.setAttribute('aria-label',words.show);toggle.setAttribute('aria-pressed','false');toggle.innerHTML=eye;control.appendChild(toggle);
  }
  toggle.classList.add('mahline-password-toggle');
  toggle.setAttribute('aria-controls',input.id);
  if(!toggle.hasAttribute('aria-label')) toggle.setAttribute('aria-label',words.show);
  if(!toggle.hasAttribute('aria-pressed')) toggle.setAttribute('aria-pressed','false');
  if(!toggle.dataset.mahlineBound){
   toggle.dataset.mahlineBound='true';
   toggle.addEventListener('click',function(){
    const visible=input.type==='password';input.type=visible?'text':'password';
    toggle.setAttribute('aria-pressed',String(visible));toggle.setAttribute('aria-label',visible?words.hide:words.show);
    toggle.innerHTML=visible?eyeOff:eye;
   });
  }
  const isCurrent=input.autocomplete==='current-password'||input.name==='current_password';
  if(isCurrent||input.name==='password_confirmation'||input.id==='password_confirmation'||input.readOnly||input.disabled||input.type!=='password') return;
  let guidanceHost=control.parentElement.classList.contains('input-wrapper')?control.parentElement.parentElement:control.parentElement;
  let guidance=guidanceHost.querySelector(':scope > .mahline-password-guidance');
  if(!guidance){
   guidance=document.createElement('div');guidance.className='mahline-password-guidance';guidance.setAttribute('aria-live','polite');
   const meter=document.createElement('div');meter.className='mahline-password-meter';
   const count=document.createElement('span');count.textContent=words.count+': ';
   const countValue=document.createElement('strong');countValue.textContent='0 / 128';count.appendChild(countValue);meter.appendChild(count);
   const status=document.createElement('span');status.textContent=words.length;meter.appendChild(status);guidance.appendChild(meter);
   const list=document.createElement('ul');list.className='mahline-password-rules';
   [['length',words.length],['max',words.max],['upper',words.upper],['lower',words.lower],['digit',words.digit],['special',words.special]].forEach(function(rule){
    const li=document.createElement('li');li.className='mahline-password-rule';li.dataset.rule=rule[0];li.textContent=rule[1];list.appendChild(li);
   });
   guidance.appendChild(list);guidanceHost.appendChild(guidance);
  }
  const update=function(){
   const value=input.value||'',checks={length:Array.from(value).length>=12,max:Array.from(value).length<=128,upper:/\p{Lu}/u.test(value),lower:/\p{Ll}/u.test(value),digit:/\p{N}/u.test(value),special:/[^\p{L}\p{N}\p{Z}\s]/u.test(value)};
   const countValue=guidance.querySelector('.mahline-password-meter strong');if(countValue)countValue.textContent=Array.from(value).length+' / 128';
   guidance.querySelectorAll('[data-rule]').forEach(function(item){const valid=checks[item.dataset.rule];item.classList.toggle('is-valid',valid);item.classList.toggle('is-invalid',value.length>0&&!valid);});
   const status=guidance.querySelector('.mahline-password-meter span:last-child');if(status)status.textContent=checks.length&&checks.max?words.length+' ✓':words.length+' / '+words.max;
  };
  input.addEventListener('input',update);update();
 });
}
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',initMahlinePasswordEnhancements,{once:true});
else initMahlinePasswordEnhancements();
</script>