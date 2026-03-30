import "./bootstrap";
import { themeChange } from "theme-change";
import Alpine from "alpinejs";
import "./components/login-timer";
window.Alpine = Alpine;
Alpine.start();
themeChange();
