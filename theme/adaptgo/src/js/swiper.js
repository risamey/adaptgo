// Swiper подключаем только с нужными модулями, а не весь bundle.
// Модуль импортируется первым в app.js, чтобы window.Swiper был готов до main.js.
import Swiper from 'swiper';
import { A11y, Autoplay, FreeMode, Keyboard, Navigation, Pagination, Parallax, Thumbs, Zoom } from 'swiper/modules';

Swiper.use([A11y, Autoplay, FreeMode, Keyboard, Navigation, Pagination, Parallax, Thumbs, Zoom]);
window.Swiper = Swiper;
