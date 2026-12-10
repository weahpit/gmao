/* Local editor: source stays text, preview uses text nodes and fixed formatting tags only. */
const english = document.documentElement.lang.startsWith('en');
const words = english ? {text:'Text',tooMany:'Up to 20 files.',tooBig:'20 MB per file maximum.',preview:'Preview',edit:'Edit'} : {text:'Texte',tooMany:'20 fichiers maximum.',tooBig:'20 Mo maximum par fichier.',preview:'Aperçu',edit:'Modifier'};
function inline(text, parent) {
 const pattern = /(\*\*[^*\n]+\*\*|\*[^*\n]+\*|\+\+[^+\n]+\+\+|`[^`\n]+`)/g;
 let start=0;
 for(const match of text.matchAll(pattern)) {
  parent.append(document.createTextNode(text.slice(start,match.index)));
  const token=match[0];let tag='em',n=1;
  if(token.startsWith('**')){tag='strong';n=2;}else if(token.startsWith('++')){tag='u';n=2;}else if(token.startsWith('`'))tag='code';
  const node=document.createElement(tag);node.textContent=token.slice(n,-n);parent.append(node);start=match.index+token.length;
 }
 parent.append(document.createTextNode(text.slice(start)));
}
function preview(text, pane, rich) {
 pane.replaceChildren();
 if(!rich){const p=document.createElement('p');p.style.whiteSpace='pre-wrap';p.textContent=text;pane.append(p);return;}
 let list=null;
 for(const line of text.replace(/\r\n?/g,'\n').split('\n')) {
  const bullet=line.match(/^\s*-\s+(.+)$/);const ordered=line.match(/^\s*\d+\.\s+(.+)$/);const type=bullet?'ul':ordered?'ol':null;
  if(!type)list=null;
  if(type){if(!list||list.tagName.toLowerCase()!==type){list=document.createElement(type);pane.append(list);}const item=document.createElement('li');inline((bullet||ordered)[1],item);list.append(item);continue;}
  const heading=line.match(/^##\s+(.+)$/);const quote=line.match(/^>\s?(.*)$/);
  if(!line.trim()){pane.append(document.createElement('br'));continue;}
  const node=document.createElement(heading?'h3':quote?'blockquote':'p');inline(heading?heading[1]:quote?quote[1]:line,node);pane.append(node);
 }
}
function init() {
 document.querySelectorAll('[data-rc-editor]').forEach(editor=>{
  if(editor.dataset.rcReady)return;editor.dataset.rcReady='1';
  const input=editor.querySelector('[data-rc-input]'),format=editor.querySelector('[data-rc-format-field]'),pane=editor.querySelector('[data-rc-preview-pane]'),counter=editor.querySelector('[data-rc-counter]'),toggle=editor.querySelector('[data-rc-preview]');
  const update=()=>{counter.textContent=`${input.value.length} / ${input.maxLength}`;if(!pane.hidden)preview(input.value,pane,format.value==='MARKDOWN');};
  editor.querySelectorAll('[data-rc-format]').forEach(button=>button.addEventListener('click',()=>{
   const command=button.dataset.rcFormat;const start=input.selectionStart,end=input.selectionEnd;const selected=input.value.slice(start,end)||words.text;let replacement=selected;
   if(command==='clear') {
    replacement=selected.replace(/\*\*([^*]+)\*\*/g,'$1').replace(/\+\+([^+]+)\+\+/g,'$1').replace(/\*([^*]+)\*/g,'$1').replace(/`([^`]+)`/g,'$1').replace(/^(##\s+|>\s?|\s*-\s+|\s*\d+\.\s+)/gm,'');
   }else if(['bold','italic','underline','code'].includes(command)){const mark={bold:'**',italic:'*',underline:'++',code:'`'}[command];replacement=mark+selected+mark;}
   else {const prefixes={heading:'## ',bullet:'- ',numbered:'1. ',quote:'> '};replacement=selected.split('\n').map((line,i)=>(command==='numbered'?`${i+1}. `:prefixes[command])+line).join('\n');if(start>0&&input.value[start-1]!=='\n')replacement='\n'+replacement;}
   if(input.value.length-(end-start)+replacement.length>input.maxLength)return;
   input.setRangeText(replacement,start,end,'select');format.value='MARKDOWN';input.focus();input.dispatchEvent(new Event('input',{bubbles:true}));
  }));
  toggle.addEventListener('click',()=>{pane.hidden=!pane.hidden;toggle.setAttribute('aria-pressed',String(!pane.hidden));toggle.textContent=pane.hidden?words.preview:words.edit;update();});
  input.addEventListener('input',update);update();
  input.addEventListener('keydown',event=>{if((event.ctrlKey||event.metaKey)&&['b','i','u'].includes(event.key.toLowerCase())){event.preventDefault();editor.querySelector(`[data-rc-format="${{b:'bold',i:'italic',u:'underline'}[event.key.toLowerCase()]}"]`).click();}});
 });
 document.querySelectorAll('[data-rc-upload]').forEach(box=>{
  if(box.dataset.rcReady)return;box.dataset.rcReady='1';const input=box.querySelector('input[type="file"]'),expected=box.querySelector('[name="fichiers_attendus"]'),list=box.querySelector('[data-rc-files]');
  const update=()=>{const files=Array.from(input.files||[]);expected.value=String(files.length);list.replaceChildren();input.setCustomValidity(files.length>20?words.tooMany:files.some(f=>f.size>20*1024*1024)?words.tooBig:'');for(const file of files){const li=document.createElement('li');const name=document.createElement('strong');name.textContent=file.name;const size=document.createElement('span');size.textContent=`${(file.size/1024/1024).toFixed(2)} Mo`;li.append(name,size);list.append(li);}};
  input.addEventListener('change',update);box.closest('form').addEventListener('submit',()=>{expected.value=String((input.files||[]).length);});update();
 });
}
init();document.addEventListener('turbo:load',init);
