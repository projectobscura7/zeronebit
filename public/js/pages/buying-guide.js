(function(){'use strict';
var nav=document.querySelector('.bg-nav');var sections,links;if(!nav)return;

function init(){sections=document.querySelectorAll('.bg-page section[id]');links=nav.querySelectorAll('a');window.addEventListener('scroll',throttle(highlight,100));document.querySelectorAll('.bg-budget-tier .tier-header').forEach(function(h){h.addEventListener('click',function(){this.parentElement.classList.toggle('expanded');});});}

function highlight(){var scrollY=window.scrollY+120;sections.forEach(function(s){var top=s.offsetTop,bot=top+s.offsetHeight;var id=s.getAttribute('id');links.forEach(function(l){l.classList.toggle('active',l.getAttribute('href')==='#'+id&&scrollY>=top&&scrollY<bot);});});}

function throttle(fn,delay){var last=0;return function(){var now=Date.now();if(now-last>=delay){last=now;fn.apply(this,arguments);}};}

if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}

document.querySelectorAll('a[href^="#"]').forEach(function(a){a.addEventListener('click',function(e){var t=document.querySelector(this.getAttribute('href'));if(t){e.preventDefault();window.scrollTo({top:t.offsetTop-100,behavior:'smooth'});}});});
})();
