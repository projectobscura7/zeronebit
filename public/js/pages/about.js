(function(){'use strict';var init=false,OFFSET=80;
function scrollTo(el){if(!el)return;var p=el.getBoundingClientRect().top+window.pageYOffset-OFFSET;window.scrollTo({top:p,behavior:'smooth'});}
function initScroll(){if(init)return;init=true;
document.querySelectorAll('a[href^="#"]').forEach(function(a){a.addEventListener('click',function(e){var h=this.getAttribute('href');if(h&&h!=='#'){var t=document.querySelector(h);if(t){e.preventDefault();scrollTo(t);if(history.pushState)history.pushState(null,null,h);}}});});}
function handleHash(){var h=window.location.hash;if(h&&h!=='#'){setTimeout(function(){var t=document.querySelector(h);if(t)scrollTo(t);},100);}}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',function(){initScroll();handleHash();});}else{initScroll();handleHash();}
})();
