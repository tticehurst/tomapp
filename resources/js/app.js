import "./bootstrap";
import { themeChange } from "theme-change";
import Alpine from "alpinejs";
import "./components/login-timer";
import "./components/two-factor-settings";
window.Alpine = Alpine;
Alpine.start();
themeChange();
