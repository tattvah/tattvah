/******/ (() => { // webpackBootstrap
/******/ 	var __webpack_modules__ = ({

/***/ "../../node_modules/aos/dist/aos.js"
/*!******************************************!*\
  !*** ../../node_modules/aos/dist/aos.js ***!
  \******************************************/
(module) {

!function(e,t){ true?module.exports=t():0}(this,function(){return function(e){function t(o){if(n[o])return n[o].exports;var i=n[o]={exports:{},id:o,loaded:!1};return e[o].call(i.exports,i,i.exports,t),i.loaded=!0,i.exports}var n={};return t.m=e,t.c=n,t.p="dist/",t(0)}([function(e,t,n){"use strict";function o(e){return e&&e.__esModule?e:{default:e}}var i=Object.assign||function(e){for(var t=1;t<arguments.length;t++){var n=arguments[t];for(var o in n)Object.prototype.hasOwnProperty.call(n,o)&&(e[o]=n[o])}return e},r=n(1),a=(o(r),n(6)),u=o(a),c=n(7),s=o(c),f=n(8),d=o(f),l=n(9),p=o(l),m=n(10),b=o(m),v=n(11),y=o(v),g=n(14),h=o(g),w=[],k=!1,x={offset:120,delay:0,easing:"ease",duration:400,disable:!1,once:!1,startEvent:"DOMContentLoaded",throttleDelay:99,debounceDelay:50,disableMutationObserver:!1},j=function(){var e=arguments.length>0&&void 0!==arguments[0]&&arguments[0];if(e&&(k=!0),k)return w=(0,y.default)(w,x),(0,b.default)(w,x.once),w},O=function(){w=(0,h.default)(),j()},M=function(){w.forEach(function(e,t){e.node.removeAttribute("data-aos"),e.node.removeAttribute("data-aos-easing"),e.node.removeAttribute("data-aos-duration"),e.node.removeAttribute("data-aos-delay")})},S=function(e){return e===!0||"mobile"===e&&p.default.mobile()||"phone"===e&&p.default.phone()||"tablet"===e&&p.default.tablet()||"function"==typeof e&&e()===!0},_=function(e){x=i(x,e),w=(0,h.default)();var t=document.all&&!window.atob;return S(x.disable)||t?M():(x.disableMutationObserver||d.default.isSupported()||(console.info('\n      aos: MutationObserver is not supported on this browser,\n      code mutations observing has been disabled.\n      You may have to call "refreshHard()" by yourself.\n    '),x.disableMutationObserver=!0),document.querySelector("body").setAttribute("data-aos-easing",x.easing),document.querySelector("body").setAttribute("data-aos-duration",x.duration),document.querySelector("body").setAttribute("data-aos-delay",x.delay),"DOMContentLoaded"===x.startEvent&&["complete","interactive"].indexOf(document.readyState)>-1?j(!0):"load"===x.startEvent?window.addEventListener(x.startEvent,function(){j(!0)}):document.addEventListener(x.startEvent,function(){j(!0)}),window.addEventListener("resize",(0,s.default)(j,x.debounceDelay,!0)),window.addEventListener("orientationchange",(0,s.default)(j,x.debounceDelay,!0)),window.addEventListener("scroll",(0,u.default)(function(){(0,b.default)(w,x.once)},x.throttleDelay)),x.disableMutationObserver||d.default.ready("[data-aos]",O),w)};e.exports={init:_,refresh:j,refreshHard:O}},function(e,t){},,,,,function(e,t){(function(t){"use strict";function n(e,t,n){function o(t){var n=b,o=v;return b=v=void 0,k=t,g=e.apply(o,n)}function r(e){return k=e,h=setTimeout(f,t),M?o(e):g}function a(e){var n=e-w,o=e-k,i=t-n;return S?j(i,y-o):i}function c(e){var n=e-w,o=e-k;return void 0===w||n>=t||n<0||S&&o>=y}function f(){var e=O();return c(e)?d(e):void(h=setTimeout(f,a(e)))}function d(e){return h=void 0,_&&b?o(e):(b=v=void 0,g)}function l(){void 0!==h&&clearTimeout(h),k=0,b=w=v=h=void 0}function p(){return void 0===h?g:d(O())}function m(){var e=O(),n=c(e);if(b=arguments,v=this,w=e,n){if(void 0===h)return r(w);if(S)return h=setTimeout(f,t),o(w)}return void 0===h&&(h=setTimeout(f,t)),g}var b,v,y,g,h,w,k=0,M=!1,S=!1,_=!0;if("function"!=typeof e)throw new TypeError(s);return t=u(t)||0,i(n)&&(M=!!n.leading,S="maxWait"in n,y=S?x(u(n.maxWait)||0,t):y,_="trailing"in n?!!n.trailing:_),m.cancel=l,m.flush=p,m}function o(e,t,o){var r=!0,a=!0;if("function"!=typeof e)throw new TypeError(s);return i(o)&&(r="leading"in o?!!o.leading:r,a="trailing"in o?!!o.trailing:a),n(e,t,{leading:r,maxWait:t,trailing:a})}function i(e){var t="undefined"==typeof e?"undefined":c(e);return!!e&&("object"==t||"function"==t)}function r(e){return!!e&&"object"==("undefined"==typeof e?"undefined":c(e))}function a(e){return"symbol"==("undefined"==typeof e?"undefined":c(e))||r(e)&&k.call(e)==d}function u(e){if("number"==typeof e)return e;if(a(e))return f;if(i(e)){var t="function"==typeof e.valueOf?e.valueOf():e;e=i(t)?t+"":t}if("string"!=typeof e)return 0===e?e:+e;e=e.replace(l,"");var n=m.test(e);return n||b.test(e)?v(e.slice(2),n?2:8):p.test(e)?f:+e}var c="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(e){return typeof e}:function(e){return e&&"function"==typeof Symbol&&e.constructor===Symbol&&e!==Symbol.prototype?"symbol":typeof e},s="Expected a function",f=NaN,d="[object Symbol]",l=/^\s+|\s+$/g,p=/^[-+]0x[0-9a-f]+$/i,m=/^0b[01]+$/i,b=/^0o[0-7]+$/i,v=parseInt,y="object"==("undefined"==typeof t?"undefined":c(t))&&t&&t.Object===Object&&t,g="object"==("undefined"==typeof self?"undefined":c(self))&&self&&self.Object===Object&&self,h=y||g||Function("return this")(),w=Object.prototype,k=w.toString,x=Math.max,j=Math.min,O=function(){return h.Date.now()};e.exports=o}).call(t,function(){return this}())},function(e,t){(function(t){"use strict";function n(e,t,n){function i(t){var n=b,o=v;return b=v=void 0,O=t,g=e.apply(o,n)}function r(e){return O=e,h=setTimeout(f,t),M?i(e):g}function u(e){var n=e-w,o=e-O,i=t-n;return S?x(i,y-o):i}function s(e){var n=e-w,o=e-O;return void 0===w||n>=t||n<0||S&&o>=y}function f(){var e=j();return s(e)?d(e):void(h=setTimeout(f,u(e)))}function d(e){return h=void 0,_&&b?i(e):(b=v=void 0,g)}function l(){void 0!==h&&clearTimeout(h),O=0,b=w=v=h=void 0}function p(){return void 0===h?g:d(j())}function m(){var e=j(),n=s(e);if(b=arguments,v=this,w=e,n){if(void 0===h)return r(w);if(S)return h=setTimeout(f,t),i(w)}return void 0===h&&(h=setTimeout(f,t)),g}var b,v,y,g,h,w,O=0,M=!1,S=!1,_=!0;if("function"!=typeof e)throw new TypeError(c);return t=a(t)||0,o(n)&&(M=!!n.leading,S="maxWait"in n,y=S?k(a(n.maxWait)||0,t):y,_="trailing"in n?!!n.trailing:_),m.cancel=l,m.flush=p,m}function o(e){var t="undefined"==typeof e?"undefined":u(e);return!!e&&("object"==t||"function"==t)}function i(e){return!!e&&"object"==("undefined"==typeof e?"undefined":u(e))}function r(e){return"symbol"==("undefined"==typeof e?"undefined":u(e))||i(e)&&w.call(e)==f}function a(e){if("number"==typeof e)return e;if(r(e))return s;if(o(e)){var t="function"==typeof e.valueOf?e.valueOf():e;e=o(t)?t+"":t}if("string"!=typeof e)return 0===e?e:+e;e=e.replace(d,"");var n=p.test(e);return n||m.test(e)?b(e.slice(2),n?2:8):l.test(e)?s:+e}var u="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(e){return typeof e}:function(e){return e&&"function"==typeof Symbol&&e.constructor===Symbol&&e!==Symbol.prototype?"symbol":typeof e},c="Expected a function",s=NaN,f="[object Symbol]",d=/^\s+|\s+$/g,l=/^[-+]0x[0-9a-f]+$/i,p=/^0b[01]+$/i,m=/^0o[0-7]+$/i,b=parseInt,v="object"==("undefined"==typeof t?"undefined":u(t))&&t&&t.Object===Object&&t,y="object"==("undefined"==typeof self?"undefined":u(self))&&self&&self.Object===Object&&self,g=v||y||Function("return this")(),h=Object.prototype,w=h.toString,k=Math.max,x=Math.min,j=function(){return g.Date.now()};e.exports=n}).call(t,function(){return this}())},function(e,t){"use strict";function n(e){var t=void 0,o=void 0,i=void 0;for(t=0;t<e.length;t+=1){if(o=e[t],o.dataset&&o.dataset.aos)return!0;if(i=o.children&&n(o.children))return!0}return!1}function o(){return window.MutationObserver||window.WebKitMutationObserver||window.MozMutationObserver}function i(){return!!o()}function r(e,t){var n=window.document,i=o(),r=new i(a);u=t,r.observe(n.documentElement,{childList:!0,subtree:!0,removedNodes:!0})}function a(e){e&&e.forEach(function(e){var t=Array.prototype.slice.call(e.addedNodes),o=Array.prototype.slice.call(e.removedNodes),i=t.concat(o);if(n(i))return u()})}Object.defineProperty(t,"__esModule",{value:!0});var u=function(){};t.default={isSupported:i,ready:r}},function(e,t){"use strict";function n(e,t){if(!(e instanceof t))throw new TypeError("Cannot call a class as a function")}function o(){return navigator.userAgent||navigator.vendor||window.opera||""}Object.defineProperty(t,"__esModule",{value:!0});var i=function(){function e(e,t){for(var n=0;n<t.length;n++){var o=t[n];o.enumerable=o.enumerable||!1,o.configurable=!0,"value"in o&&(o.writable=!0),Object.defineProperty(e,o.key,o)}}return function(t,n,o){return n&&e(t.prototype,n),o&&e(t,o),t}}(),r=/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i,a=/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i,u=/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino|android|ipad|playbook|silk/i,c=/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i,s=function(){function e(){n(this,e)}return i(e,[{key:"phone",value:function(){var e=o();return!(!r.test(e)&&!a.test(e.substr(0,4)))}},{key:"mobile",value:function(){var e=o();return!(!u.test(e)&&!c.test(e.substr(0,4)))}},{key:"tablet",value:function(){return this.mobile()&&!this.phone()}}]),e}();t.default=new s},function(e,t){"use strict";Object.defineProperty(t,"__esModule",{value:!0});var n=function(e,t,n){var o=e.node.getAttribute("data-aos-once");t>e.position?e.node.classList.add("aos-animate"):"undefined"!=typeof o&&("false"===o||!n&&"true"!==o)&&e.node.classList.remove("aos-animate")},o=function(e,t){var o=window.pageYOffset,i=window.innerHeight;e.forEach(function(e,r){n(e,i+o,t)})};t.default=o},function(e,t,n){"use strict";function o(e){return e&&e.__esModule?e:{default:e}}Object.defineProperty(t,"__esModule",{value:!0});var i=n(12),r=o(i),a=function(e,t){return e.forEach(function(e,n){e.node.classList.add("aos-init"),e.position=(0,r.default)(e.node,t.offset)}),e};t.default=a},function(e,t,n){"use strict";function o(e){return e&&e.__esModule?e:{default:e}}Object.defineProperty(t,"__esModule",{value:!0});var i=n(13),r=o(i),a=function(e,t){var n=0,o=0,i=window.innerHeight,a={offset:e.getAttribute("data-aos-offset"),anchor:e.getAttribute("data-aos-anchor"),anchorPlacement:e.getAttribute("data-aos-anchor-placement")};switch(a.offset&&!isNaN(a.offset)&&(o=parseInt(a.offset)),a.anchor&&document.querySelectorAll(a.anchor)&&(e=document.querySelectorAll(a.anchor)[0]),n=(0,r.default)(e).top,a.anchorPlacement){case"top-bottom":break;case"center-bottom":n+=e.offsetHeight/2;break;case"bottom-bottom":n+=e.offsetHeight;break;case"top-center":n+=i/2;break;case"bottom-center":n+=i/2+e.offsetHeight;break;case"center-center":n+=i/2+e.offsetHeight/2;break;case"top-top":n+=i;break;case"bottom-top":n+=e.offsetHeight+i;break;case"center-top":n+=e.offsetHeight/2+i}return a.anchorPlacement||a.offset||isNaN(t)||(o=t),n+o};t.default=a},function(e,t){"use strict";Object.defineProperty(t,"__esModule",{value:!0});var n=function(e){for(var t=0,n=0;e&&!isNaN(e.offsetLeft)&&!isNaN(e.offsetTop);)t+=e.offsetLeft-("BODY"!=e.tagName?e.scrollLeft:0),n+=e.offsetTop-("BODY"!=e.tagName?e.scrollTop:0),e=e.offsetParent;return{top:n,left:t}};t.default=n},function(e,t){"use strict";Object.defineProperty(t,"__esModule",{value:!0});var n=function(e){return e=e||document.querySelectorAll("[data-aos]"),Array.prototype.map.call(e,function(e){return{node:e}})};t.default=n}])});

/***/ },

/***/ "../src-utilities/footer.js"
/*!**********************************!*\
  !*** ../src-utilities/footer.js ***!
  \**********************************/
() {

// Deployed.....

document.addEventListener('DOMContentLoaded', () => {
  const cartDrawer = document.getElementById('sl-cart-drawer');
  const cartBackdrop = document.getElementById('sl-cart-backdrop');
  const cartClose = document.getElementById('sl-cart-close');
  const cartTriggers = document.querySelectorAll('.sl-cart-wrapper, [href="/cart"]');
  const cartItemsContainer = document.getElementById('sl-cart-items');
  const cartSubtotal = document.getElementById('sl-cart-subtotal');
  const cartBadge = document.querySelector('.sl-cart-badge');
  let cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
  const saveCart = (notifyCheckout = true) => {
    localStorage.setItem('tattvah_cart', JSON.stringify(cart));
    renderCart();
    if (notifyCheckout) {
      window.dispatchEvent(new CustomEvent('tattvah:cart-updated', {
        detail: {
          cart: cart.map(it => ({
            ...it
          }))
        }
      }));
    }
  };
  window.addEventListener('tattvah:sync-cart-drawer', () => {
    cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
    renderCart();
  });
  const toggleCart = (show = true) => {
    if (!cartDrawer || !cartBackdrop) return;
    if (show) {
      cartDrawer.classList.remove('translate-x-full');
      cartBackdrop.classList.remove('opacity-0', 'pointer-events-none');
    } else {
      cartDrawer.classList.add('translate-x-full');
      cartBackdrop.classList.add('opacity-0', 'pointer-events-none');
    }
  };
  if (cartTriggers.length) {
    cartTriggers.forEach(btn => btn.addEventListener('click', e => {
      e.preventDefault();
      toggleCart(true);
    }));
  }
  if (cartClose) cartClose.addEventListener('click', () => toggleCart(false));
  if (cartBackdrop) cartBackdrop.addEventListener('click', () => toggleCart(false));
  window.addToCart = (id, title, price, image, qty = 1, maxStock = null) => {
    const cleanQty = Math.max(1, parseInt(qty, 10) || 1);
    const cap = Number.isFinite(Number(maxStock)) && Number(maxStock) > 0 ? Number(maxStock) : null;
    const existing = cart.find(i => i.id === id);
    if (existing) {
      const nextQty = existing.quantity + cleanQty;
      const activeCap = cap !== null ? cap : Number.isFinite(Number(existing.maxStock)) && Number(existing.maxStock) > 0 ? Number(existing.maxStock) : null;
      existing.quantity = activeCap !== null ? Math.min(activeCap, nextQty) : nextQty;
      if (cap !== null) existing.maxStock = cap;
    } else {
      const item = {
        id,
        title,
        price: parseFloat(price),
        image,
        quantity: cap !== null ? Math.min(cap, cleanQty) : cleanQty
      };
      if (cap !== null) item.maxStock = cap;
      cart.push(item);
    }
    saveCart();
    toggleCart(true);
  };
  window.updateCartQty = (id, change) => {
    const item = cart.find(i => i.id === id);
    if (item) {
      let nextQty = item.quantity + change;
      if (change > 0 && Number.isFinite(Number(item.maxStock)) && Number(item.maxStock) > 0) {
        nextQty = Math.min(Number(item.maxStock), nextQty);
      }
      item.quantity = nextQty;
      if (item.quantity <= 0) {
        cart = cart.filter(i => i.id !== id);
      }
      saveCart();
    }
  };
  const renderCart = () => {
    if (!cartItemsContainer) return;
    cartItemsContainer.innerHTML = '';
    let total = 0;
    let count = 0;
    if (cart.length === 0) {
      cartItemsContainer.innerHTML = '<div class="text-center text-xl text-gray-500 mt-10">Your cart is empty.</div>';
      const chkBtn = document.getElementById('sl-checkout-btn');
      if (chkBtn) chkBtn.classList.add('opacity-50', 'pointer-events-none');
    } else {
      const chkBtn = document.getElementById('sl-checkout-btn');
      if (chkBtn) chkBtn.classList.remove('opacity-50', 'pointer-events-none');
      cart.forEach(item => {
        total += item.price * item.quantity;
        count += item.quantity;
        cartItemsContainer.innerHTML += `
                    <div class="flex gap-5 items-center border-b border-gray-100 pb-5">
                        <img src="${item.image}" alt="${item.title}" class="w-24 h-24 object-cover rounded shadow-sm">
                        <div class="flex-grow">
                            <h4 class="text-3xl font-semibold text-gray-800">${item.title}</h4>
                            <div class="text-brand-primary text-2xl font-bold mt-2">Rs. ${item.price}</div>
                            <div class="flex items-center gap-4 mt-4">
                                <button onclick="updateCartQty('${item.id}', -1)" class="w-12 h-12 flex items-center justify-center bg-gray-100 rounded text-gray-600 hover:bg-gray-200 text-2xl">-</button>
                                <span class="text-xl font-medium">${item.quantity}</span>
                                <button onclick="updateCartQty('${item.id}', 1)" class="w-12 h-12 flex items-center justify-center bg-gray-100 rounded text-gray-600 hover:bg-gray-200 text-2xl">+</button>
                            </div>
                        </div>
                        <button onclick="updateCartQty('${item.id}', -999)" class="text-gray-400 hover:text-red-500 ml-2" title="Remove">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                `;
      });
    }
    if (cartSubtotal) cartSubtotal.innerText = 'Rs. ' + total.toLocaleString();
    if (cartBadge) cartBadge.innerText = count;
  };

  // Global listener for dynamic "Add to Cart" buttons
  document.body.addEventListener('click', e => {
    const btn = e.target.closest('.add-to-cart-btn');
    if (btn) {
      e.preventDefault();
      if (btn.disabled) return;
      const id = btn.dataset.id;
      const title = btn.dataset.title;
      const price = btn.dataset.price;
      const image = btn.dataset.image;
      const maxStock = btn.dataset.stock ? parseInt(btn.dataset.stock, 10) : null;
      if (id && title && price && image) {
        window.addToCart(id, title, price, image, 1, maxStock);
      }
    }
  });
  renderCart(); // Initial render
});

/***/ },

/***/ "../src-utilities/header.js"
/*!**********************************!*\
  !*** ../src-utilities/header.js ***!
  \**********************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

"use strict";
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var aos__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! aos */ "../../node_modules/aos/dist/aos.js");
/* harmony import */ var aos__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(aos__WEBPACK_IMPORTED_MODULE_0__);

aos__WEBPACK_IMPORTED_MODULE_0___default().init();

// Header Interactive Logic: Search Toggle & Mobile Drawer Support
document.addEventListener('DOMContentLoaded', function () {
  const searchToggle = document.getElementById('sl-search-toggle');
  const searchPanel = document.getElementById('sl-search-panel');
  const hamburgerBtn = document.getElementById('toggle-btn');
  const drawerCloseBtn = document.getElementById('sl-drawer-close-btn');
  const mobileDrawer = document.getElementById('side-navbar');
  const drawerOverlay = document.getElementById('sl-drawer-backdrop');

  // Toggle Search Dropdown (Inline)
  if (searchToggle && searchPanel) {
    searchToggle.addEventListener('click', function (e) {
      e.preventDefault();
      searchPanel.classList.toggle('open');
      if (searchPanel.classList.contains('open')) {
        const input = searchPanel.querySelector('input');
        if (input) input.focus();
      }
    });
  }

  // Mobile Drawer Open
  if (hamburgerBtn && mobileDrawer) {
    hamburgerBtn.addEventListener('click', function (e) {
      e.preventDefault();
      mobileDrawer.classList.add('open');
      if (drawerOverlay) drawerOverlay.classList.add('open');
    });
  }

  // Mobile Drawer Close
  function closeDrawer() {
    if (mobileDrawer) mobileDrawer.classList.remove('open');
    if (drawerOverlay) drawerOverlay.classList.remove('open');
  }
  if (drawerCloseBtn) {
    drawerCloseBtn.addEventListener('click', closeDrawer);
  }
  if (drawerOverlay) {
    drawerOverlay.addEventListener('click', closeDrawer);
  }
});

/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	const __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		const cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		const module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			const e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId].call(module.exports, module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	// getDefaultExport function for compatibility with non-harmony modules
/******/ 	__webpack_require__.n = (module) => {
/******/ 		const getter = module && module.__esModule ?
/******/ 			() => (module['default']) :
/******/ 			() => (module);
/******/ 		__webpack_require__.d(getter, { a: getter });
/******/ 		return getter;
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	// define getter/value functions for harmony exports
/******/ 	__webpack_require__.d = (exports, definition) => {
/******/ 		for(var key in definition) {
/******/ 			if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 				Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 			}
/******/ 		}
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	__webpack_require__.o = (obj, prop) => (Object.hasOwn(obj, prop));
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	// define __esModule on exports
/******/ 	__webpack_require__.r = (exports) => {
/******/ 		Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 		Object.defineProperty(exports, '__esModule', { value: true });
/******/ 	};
/******/ 	
/************************************************************************/
let __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be in strict mode.
(() => {
"use strict";
/*!******************************!*\
  !*** ./checkout/checkout.js ***!
  \******************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _src_utilities_header__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ./../../src-utilities/header */ "../src-utilities/header.js");
/* harmony import */ var _src_utilities_footer__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./../../src-utilities/footer */ "../src-utilities/footer.js");
/* harmony import */ var _src_utilities_footer__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_src_utilities_footer__WEBPACK_IMPORTED_MODULE_1__);


function escapeHtml(str) {
  return String(str !== null && str !== void 0 ? str : '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function ensureRazorpayLoaded() {
  if (typeof window.Razorpay !== 'undefined') {
    return Promise.resolve(true);
  }
  const existing = document.querySelector('script[src*="checkout.razorpay.com/v1/checkout.js"]');
  if (existing) {
    return new Promise(resolve => {
      existing.addEventListener('load', () => resolve(typeof window.Razorpay !== 'undefined'));
      existing.addEventListener('error', () => resolve(false));
      setTimeout(() => resolve(typeof window.Razorpay !== 'undefined'), 5000);
    });
  }
  return new Promise(resolve => {
    const script = document.createElement('script');
    script.src = 'https://checkout.razorpay.com/v1/checkout.js';
    script.async = true;
    script.onload = () => resolve(typeof window.Razorpay !== 'undefined');
    script.onerror = () => resolve(false);
    document.head.appendChild(script);
  });
}
document.addEventListener('DOMContentLoaded', () => {
  let cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
  const itemsContainer = document.getElementById('checkout-cart-items');
  const subtotalEl = document.getElementById('checkout-subtotal');
  const shippingEl = document.getElementById('checkout-shipping');
  const shippingNoteEl = document.getElementById('checkout-shipping-note');
  const totalEl = document.getElementById('checkout-total');
  const placeOrderBtn = document.getElementById('place-order-btn');
  const checkoutForm = document.getElementById('checkout-form');
  const msgEl = document.getElementById('checkout-message');
  if (!itemsContainer) return;
  const config = window.tattvahCheckoutConfig || {};
  const ajaxUrl = config.ajax_url || '/wp-admin/admin-ajax.php';
  const nonce = config.nonce || '';
  let freeShippingThreshold = Number.isFinite(Number(config.free_shipping_threshold)) ? Number(config.free_shipping_threshold) : 700;
  let flatShippingFee = Number.isFinite(Number(config.flat_shipping_fee)) ? Number(config.flat_shipping_fee) : 70;
  const showMessage = (text, isSuccess = false) => {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = isSuccess ? 'mt-6 text-center text-lg font-semibold text-green-700 block p-4 bg-green-50 border border-green-200 rounded' : 'mt-6 text-center text-lg font-semibold text-red-600 block p-4 bg-red-50 border border-red-200 rounded';
  };
  const clearMessage = () => {
    if (!msgEl) return;
    msgEl.className = 'mt-6 text-center text-lg font-semibold hidden';
    msgEl.textContent = '';
  };
  const setSubmitting = (submitting, label = 'Place Order') => {
    if (!placeOrderBtn) return;
    placeOrderBtn.disabled = submitting;
    placeOrderBtn.textContent = label;
  };
  const overlayEl = document.getElementById('tattvah-payment-overlay');
  const loaderTitleEl = document.getElementById('tattvah-loader-title');
  const loaderSubEl = document.getElementById('tattvah-loader-subtitle');
  const showLoader = (title, subtitle) => {
    if (!overlayEl) return;
    if (loaderTitleEl && title) loaderTitleEl.textContent = title;
    if (loaderSubEl && subtitle) loaderSubEl.textContent = subtitle;
    overlayEl.classList.remove('hidden');
    overlayEl.classList.add('flex');
  };
  const hideLoader = () => {
    if (!overlayEl) return;
    overlayEl.classList.add('hidden');
    overlayEl.classList.remove('flex');
  };
  const updateShippingSummary = (subtotal, serverShippingFee = null, serverTotal = null) => {
    const cleanSubtotal = Math.max(0, Number(subtotal) || 0);
    const shippingFee = cleanSubtotal <= 0 ? 0 : serverShippingFee !== null ? Number(serverShippingFee) : cleanSubtotal >= freeShippingThreshold ? 0 : flatShippingFee;
    const grandTotal = serverTotal !== null ? Number(serverTotal) : cleanSubtotal + shippingFee;
    if (subtotalEl) subtotalEl.innerText = 'Rs. ' + cleanSubtotal.toLocaleString();
    if (shippingEl) {
      if (cleanSubtotal <= 0) {
        shippingEl.innerText = 'Rs. 0';
        shippingEl.className = 'font-semibold text-gray-700';
      } else if (shippingFee > 0) {
        shippingEl.innerText = 'Rs. ' + shippingFee.toLocaleString();
        shippingEl.className = 'font-semibold text-gray-900';
      } else {
        shippingEl.innerText = 'Free';
        shippingEl.className = 'font-semibold text-green-700';
      }
    }
    if (shippingNoteEl) {
      if (cleanSubtotal > 0 && shippingFee > 0 && freeShippingThreshold > cleanSubtotal) {
        const remaining = Math.ceil(freeShippingThreshold - cleanSubtotal);
        shippingNoteEl.textContent = `Add Rs. ${remaining.toLocaleString()} more for free shipping (orders Rs. ${freeShippingThreshold.toLocaleString()}+).`;
        shippingNoteEl.classList.remove('hidden');
      } else {
        shippingNoteEl.textContent = '';
        shippingNoteEl.classList.add('hidden');
      }
    }
    if (totalEl) totalEl.innerText = 'Rs. ' + grandTotal.toLocaleString();
  };
  const renderCheckoutCart = (serverSummary = null) => {
    itemsContainer.innerHTML = '';
    if (cart.length === 0) {
      itemsContainer.innerHTML = '<p class="text-gray-500 text-lg">Your cart is empty.</p>';
      updateShippingSummary(0, 0, 0);
      if (placeOrderBtn) {
        placeOrderBtn.disabled = true;
        placeOrderBtn.classList.add('opacity-50', 'cursor-not-allowed');
      }
      return;
    }
    if (placeOrderBtn) {
      placeOrderBtn.disabled = false;
      placeOrderBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }
    let subtotal = 0;
    cart.forEach(item => {
      const qty = parseInt(item.quantity, 10) || 1;
      const price = parseFloat(item.price) || 0;
      subtotal += price * qty;
      itemsContainer.innerHTML += `
                <div class="flex justify-between items-center text-2xl border-b border-gray-100 pb-6">
                    <div class="flex items-center gap-6">
                        <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" class="w-24 h-24 object-cover rounded-md shadow-sm border border-gray-200">
                        <div>
                            <span class="text-gray-800 font-semibold block text-2xl mb-1">${escapeHtml(item.title)}</span>
                            <span class="text-gray-500 text-xl">Qty: ${qty}</span>
                        </div>
                    </div>
                    <span class="font-bold text-gray-900 text-2xl">Rs. ${(price * qty).toLocaleString()}</span>
                </div>
            `;
    });
    if (serverSummary) {
      updateShippingSummary(serverSummary.subtotal, serverSummary.shipping_fee, serverSummary.total);
    } else {
      updateShippingSummary(subtotal);
    }
  };
  renderCheckoutCart();
  let serverSyncTimer = null;
  let isSyncingServer = false;
  const syncCheckoutCartWithServer = () => {
    if (!nonce || cart.length === 0 || isSyncingServer) return;
    isSyncingServer = true;
    const syncPayload = new URLSearchParams();
    syncPayload.append('action', 'tattvah_validate_cart');
    syncPayload.append('nonce', nonce);
    syncPayload.append('cart', JSON.stringify(cart));
    fetch(ajaxUrl, {
      method: 'POST',
      body: syncPayload
    }).then(res => res.json()).then(json => {
      if (!json || !json.success || !json.data) return;
      const validItems = Array.isArray(json.data.valid_items) ? json.data.valid_items : [];
      const removedItems = Array.isArray(json.data.removed_items) ? json.data.removed_items : [];
      const adjustedItems = Array.isArray(json.data.adjusted_items) ? json.data.adjusted_items : [];
      if (Number.isFinite(Number(json.data.free_shipping_threshold))) {
        freeShippingThreshold = Number(json.data.free_shipping_threshold);
      }
      if (Number.isFinite(Number(json.data.flat_shipping_fee))) {
        flatShippingFee = Number(json.data.flat_shipping_fee);
      }
      cart = validItems;
      localStorage.setItem('tattvah_cart', JSON.stringify(cart));
      renderCheckoutCart({
        subtotal: json.data.subtotal,
        shipping_fee: json.data.shipping_fee,
        total: json.data.total
      });
      window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));
      const notices = [];
      if (removedItems.length > 0) {
        const names = removedItems.map(r => r.title).join(', ');
        notices.push(`Removed out-of-stock / unavailable item(s): ${names}`);
      }
      if (adjustedItems.length > 0) {
        const adj = adjustedItems.map(a => `${a.title} (only ${a.stock_qty} left)`).join(', ');
        notices.push(`Adjusted quantity to available stock: ${adj}`);
      }
      if (notices.length > 0) {
        showMessage(notices.join(' '));
      }
    }).catch(() => {}).finally(() => {
      isSyncingServer = false;
    });
  };
  if (cart.length > 0) {
    syncCheckoutCartWithServer();
  }
  const handleExternalCartChange = updatedCart => {
    cart = Array.isArray(updatedCart) ? updatedCart : JSON.parse(localStorage.getItem('tattvah_cart')) || [];
    clearMessage();
    renderCheckoutCart();
    if (serverSyncTimer) clearTimeout(serverSyncTimer);
    if (cart.length > 0) {
      serverSyncTimer = setTimeout(syncCheckoutCartWithServer, 250);
    }
  };
  window.addEventListener('tattvah:cart-updated', e => {
    const nextCart = e && e.detail && Array.isArray(e.detail.cart) ? e.detail.cart : null;
    handleExternalCartChange(nextCart);
  });
  window.addEventListener('storage', e => {
    if (e && e.key === 'tattvah_cart') {
      handleExternalCartChange(null);
      window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));
    }
  });
  if (cart.length === 0 && !checkoutForm) return;
  const shipDifferentCheckbox = document.getElementById('ship_to_different');
  const shippingFields = document.getElementById('shipping_fields');
  const billingPinInput = document.getElementById('billing_postcode');
  const billingPinStatus = document.getElementById('billing-pincode-status');
  const billingStateSelect = document.getElementById('billing_state');
  const billingCityInput = document.getElementById('billing_city');
  const shippingPinInput = document.getElementById('shipping_postcode');
  const shippingPinStatus = document.getElementById('shipping-pincode-status');
  const shippingStateSelect = document.getElementById('shipping_state');
  const shippingCityInput = document.getElementById('shipping_city');

  // Client-side cache & in-flight deduplication: prevents duplicate/tab-switch/submit re-calls
  const pinCache = new Map();
  const inFlightPins = new Map();

  // Error-only PIN code feedback (never shows green "verified" message)
  const setPinError = (el, errorText) => {
    if (!el) return;
    if (!errorText) {
      el.className = 'mt-2 text-base font-medium hidden';
      el.textContent = '';
      return;
    }
    el.textContent = errorText;
    el.className = 'mt-2 text-base font-medium text-red-600 block';
  };
  const maybeAutofillLocation = (stateEl, cityEl, data) => {
    if (!data) return;
    if (stateEl && !stateEl.value && data.state) {
      const stateAliases = {
        'nct of delhi': 'delhi',
        'puducherry': 'pondicherry',
        'dadra and nagar haveli and daman and diu': 'dadra and nagar haveli',
        'jammu & kashmir': 'jammu and kashmir',
        'andaman & nicobar islands': 'andaman and nicobar islands'
      };
      const rawState = String(data.state).trim().toLowerCase();
      const normalizedTarget = stateAliases[rawState] || rawState;
      const match = Array.from(stateEl.options).find(opt => {
        const optVal = opt.value.toLowerCase();
        return optVal === rawState || optVal === normalizedTarget;
      });
      if (match) stateEl.value = match.value;
    }
    if (cityEl && !cityEl.value.trim() && data.district) {
      cityEl.value = data.district;
    }
  };
  const verifyPincodeOnce = async (pinInput, statusEl, stateEl, cityEl) => {
    if (!pinInput) return true;
    const cleanPin = pinInput.value.replace(/\D+/g, '').trim();
    if (pinInput.value !== cleanPin) {
      pinInput.value = cleanPin;
    }
    if (cleanPin.length !== 6) {
      setPinError(statusEl, '');
      return false;
    }
    if (pinCache.has(cleanPin)) {
      const cached = pinCache.get(cleanPin);
      setPinError(statusEl, cached.serviceable ? '' : cached.message);
      if (cached.serviceable) {
        maybeAutofillLocation(stateEl, cityEl, cached);
      }
      return cached.serviceable;
    }
    if (inFlightPins.has(cleanPin)) {
      const pendingResult = await inFlightPins.get(cleanPin);
      setPinError(statusEl, pendingResult.serviceable ? '' : pendingResult.message);
      if (pendingResult.serviceable) {
        maybeAutofillLocation(stateEl, cityEl, pendingResult);
      }
      return pendingResult.serviceable;
    }
    setPinError(statusEl, '');
    const requestPromise = (async () => {
      try {
        const payload = new URLSearchParams();
        payload.append('action', 'tattvah_check_pincode');
        payload.append('nonce', nonce);
        payload.append('pincode', cleanPin);
        const res = await fetch(ajaxUrl, {
          method: 'POST',
          body: payload
        });
        const json = await res.json();
        const data = json && json.data || {};
        const result = {
          serviceable: Boolean(json && json.success),
          message: data.message || 'PIN code is not valid.',
          district: data.district || '',
          state: data.state || ''
        };
        pinCache.set(cleanPin, result);
        return result;
      } catch (err) {
        return {
          serviceable: true,
          message: '',
          district: '',
          state: ''
        };
      } finally {
        inFlightPins.delete(cleanPin);
      }
    })();
    inFlightPins.set(cleanPin, requestPromise);
    const result = await requestPromise;
    setPinError(statusEl, result.serviceable ? '' : result.message);
    if (result.serviceable) {
      maybeAutofillLocation(stateEl, cityEl, result);
    }
    return result.serviceable;
  };
  const bindPincodeField = (pinInput, statusEl, stateEl, cityEl) => {
    if (!pinInput) return;
    const onPinUpdate = () => {
      const digits = pinInput.value.replace(/\D+/g, '');
      if (digits.length === 6) {
        verifyPincodeOnce(pinInput, statusEl, stateEl, cityEl);
      } else {
        setPinError(statusEl, '');
      }
    };
    pinInput.addEventListener('input', onPinUpdate);
    pinInput.addEventListener('change', onPinUpdate);
  };
  bindPincodeField(billingPinInput, billingPinStatus, billingStateSelect, billingCityInput);
  bindPincodeField(shippingPinInput, shippingPinStatus, shippingStateSelect, shippingCityInput);
  if (shipDifferentCheckbox && shippingFields) {
    shipDifferentCheckbox.addEventListener('change', e => {
      if (e.target.checked) {
        shippingFields.classList.remove('hidden');
        shippingFields.querySelectorAll('input, textarea, select').forEach(el => {
          el.required = true;
        });
      } else {
        shippingFields.classList.add('hidden');
        shippingFields.querySelectorAll('input, textarea, select').forEach(el => {
          el.required = false;
        });
        setPinError(shippingPinStatus, '');
      }
    });
  }
  if (!placeOrderBtn || !checkoutForm) return;
  placeOrderBtn.addEventListener('click', async e => {
    e.preventDefault();
    clearMessage();
    if (!checkoutForm.checkValidity()) {
      checkoutForm.reportValidity();
      return;
    }
    if (cart.length === 0) {
      showMessage('Your cart is empty.');
      return;
    }
    const shipDifferent = Boolean(shipDifferentCheckbox && shipDifferentCheckbox.checked);
    const activePinInput = shipDifferent ? shippingPinInput : billingPinInput;
    const activePinStatus = shipDifferent ? shippingPinStatus : billingPinStatus;
    const cleanActivePin = activePinInput ? activePinInput.value.replace(/\D+/g, '').trim() : '';

    // If already cached as invalid, fail fast without an extra request
    if (pinCache.has(cleanActivePin) && !pinCache.get(cleanActivePin).serviceable) {
      const invalidMsg = pinCache.get(cleanActivePin).message;
      setPinError(activePinStatus, invalidMsg);
      showMessage(invalidMsg);
      return;
    }
    const formData = new FormData(checkoutForm);
    const paymentMethodInput = document.querySelector('input[name="payment_method"]:checked');
    const paymentMethod = paymentMethodInput ? paymentMethodInput.value : 'upi';
    if (paymentMethod !== 'upi' && paymentMethod !== 'online') {
      showMessage('Please select an online payment method (UPI, Card, or NetBanking).');
      return;
    }

    // Immediate button + full-screen loader feedback; backend verifies PIN + cart + creates Razorpay order in 1 call
    setSubmitting(true, 'Preparing Payment...');
    showLoader('Preparing Secure Checkout...', 'Validating your order details and connecting to Razorpay.');
    const razorpayReady = await ensureRazorpayLoaded();
    if (!razorpayReady || typeof window.Razorpay === 'undefined') {
      hideLoader();
      showMessage('Payment gateway script could not load. Please check your internet connection and try again.');
      setSubmitting(false, 'Place Order');
      return;
    }
    const cartPayload = cart.map(item => ({
      id: parseInt(item.id, 10) || 0,
      title: item.title || '',
      quantity: parseInt(item.quantity, 10) || 1
    }));
    const data = new URLSearchParams();
    data.append('action', 'tattvah_create_razorpay_order');
    data.append('nonce', nonce);
    data.append('billing_first_name', formData.get('billing_first_name') || '');
    data.append('billing_last_name', formData.get('billing_last_name') || '');
    data.append('billing_email', formData.get('billing_email') || '');
    data.append('billing_phone', formData.get('billing_phone') || '');
    data.append('billing_address', formData.get('billing_address') || '');
    data.append('billing_city', formData.get('billing_city') || '');
    data.append('billing_state', formData.get('billing_state') || '');
    data.append('billing_postcode', formData.get('billing_postcode') || '');
    data.append('ship_to_different', shipDifferent ? '1' : '0');
    if (shipDifferent) {
      data.append('shipping_first_name', formData.get('shipping_first_name') || '');
      data.append('shipping_last_name', formData.get('shipping_last_name') || '');
      data.append('shipping_address', formData.get('shipping_address') || '');
      data.append('shipping_city', formData.get('shipping_city') || '');
      data.append('shipping_state', formData.get('shipping_state') || '');
      data.append('shipping_postcode', formData.get('shipping_postcode') || '');
    }
    data.append('order_notes', formData.get('order_notes') || '');
    data.append('payment_method', paymentMethod);
    data.append('cart', JSON.stringify(cartPayload));
    try {
      const createRes = await fetch(ajaxUrl, {
        method: 'POST',
        body: data
      });
      const createResult = await createRes.json();
      if (!createResult.success || !createResult.data || !createResult.data.razorpay_order_id) {
        hideLoader();
        showMessage(createResult.data && createResult.data.message || 'Unable to initiate payment.');
        setSubmitting(false, 'Place Order');
        return;
      }
      const rzpData = createResult.data;
      const fullName = `${formData.get('billing_first_name') || ''} ${formData.get('billing_last_name') || ''}`.trim();
      const reportPaymentAbandoned = (eventType, extra = {}) => {
        try {
          const logData = new URLSearchParams();
          logData.append('action', 'tattvah_mark_payment_abandoned');
          logData.append('nonce', nonce);
          logData.append('wp_order_id', String(rzpData.wp_order_id));
          logData.append('order_key', rzpData.order_key);
          logData.append('event_type', eventType);
          if (extra.error_description) logData.append('error_description', extra.error_description);
          if (extra.error_code) logData.append('error_code', extra.error_code);
          if (extra.razorpay_payment_id) logData.append('razorpay_payment_id', extra.razorpay_payment_id);
          fetch(ajaxUrl, {
            method: 'POST',
            body: logData,
            keepalive: true
          }).catch(() => {});
        } catch (err) {
          // Non-blocking audit call
        }
      };
      let paymentFailedReported = false;
      const options = {
        key: rzpData.key_id || config.razorpay_key_id,
        amount: rzpData.amount,
        currency: rzpData.currency || 'INR',
        name: config.store_name || 'Tattvah',
        description: rzpData.is_penny_test ? `Order ${rzpData.order_num} (Penny Test)` : `Order ${rzpData.order_num}`,
        order_id: rzpData.razorpay_order_id,
        prefill: {
          name: fullName,
          email: formData.get('billing_email') || '',
          contact: formData.get('billing_phone') || ''
        },
        theme: {
          color: config.brand_color || '#174C3C'
        },
        handler: async rzpResponse => {
          setSubmitting(true, 'Verifying Payment...');
          showLoader('Verifying Payment & Confirming Order...', 'Please wait a moment while we confirm your transaction and prepare your receipt. Do not refresh or close this window.');
          try {
            const verifyData = new URLSearchParams();
            verifyData.append('action', 'tattvah_verify_razorpay_payment');
            verifyData.append('nonce', nonce);
            verifyData.append('wp_order_id', String(rzpData.wp_order_id));
            verifyData.append('order_key', rzpData.order_key);
            verifyData.append('razorpay_order_id', rzpResponse.razorpay_order_id || rzpData.razorpay_order_id);
            verifyData.append('razorpay_payment_id', rzpResponse.razorpay_payment_id || '');
            verifyData.append('razorpay_signature', rzpResponse.razorpay_signature || '');
            const verifyRes = await fetch(ajaxUrl, {
              method: 'POST',
              body: verifyData
            });
            const verifyResult = await verifyRes.json();
            if (verifyResult.success) {
              cart = [];
              localStorage.removeItem('tattvah_cart');
              itemsContainer.innerHTML = '';
              updateShippingSummary(0, 0, 0);
              window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));
              showLoader('Order Confirmed!', 'Redirecting you to your order confirmation...');
              setSubmitting(true, 'Order Placed');
              if (verifyResult.data.redirect_url) {
                window.location.href = verifyResult.data.redirect_url;
              } else {
                hideLoader();
                showMessage('Order placed successfully!', true);
              }
            } else {
              hideLoader();
              showMessage(verifyResult.data && verifyResult.data.message || 'Payment verification failed. Please contact support.');
              setSubmitting(false, 'Place Order');
            }
          } catch (verifyErr) {
            hideLoader();
            showMessage('Unable to verify payment right now. If debited, please check with support for Order ' + rzpData.order_num);
            setSubmitting(false, 'Place Order');
          }
        },
        modal: {
          ondismiss: () => {
            hideLoader();
            if (!paymentFailedReported) {
              reportPaymentAbandoned('modal_dismissed');
              showMessage('Payment cancelled. Your order was not placed — you can retry anytime.');
            }
            setSubmitting(false, 'Place Order');
          }
        }
      };
      const rzp = new window.Razorpay(options);
      rzp.on('payment.failed', failure => {
        hideLoader();
        paymentFailedReported = true;
        const errObj = failure && failure.error || {};
        const desc = errObj.description || 'Payment failed. Please try another payment method.';
        reportPaymentAbandoned('payment_failed', {
          error_description: desc,
          error_code: errObj.code || '',
          razorpay_payment_id: errObj.metadata && errObj.metadata.payment_id || ''
        });
        showMessage('Payment Failed: ' + desc);
        setSubmitting(false, 'Place Order');
      });
      hideLoader();
      rzp.open();
    } catch (err) {
      hideLoader();
      showMessage('Error connecting to payment gateway. Please try again.');
      setSubmitting(false, 'Place Order');
    }
  });
});
})();

/******/ })()
;
//# sourceMappingURL=checkout.bundle.js.map