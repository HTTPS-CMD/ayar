export const THEME_KEY = "ayar-theme"
export const SEASON_KEY = "ayar-season"
export const SEASON_FX_KEY = "ayar-season-fx"

/**
 * Runs in <head> before the first paint, so the page never flashes the wrong theme or season.
 * The season follows the Iranian calendar in Tehran (Farvardin–Khordad spring … Dey–Esfand winter) unless one is chosen.
 */
export const THEME_SCRIPT = `(function(){try{var e=document.documentElement;var s=localStorage.getItem("${THEME_KEY}");var d=s==="dark"||(s!=="light"&&matchMedia("(prefers-color-scheme: dark)").matches);e.dataset.theme=d?"dark":"light";var z=localStorage.getItem("${SEASON_KEY}");if(z!=="winter"&&z!=="spring"&&z!=="summer"&&z!=="autumn"){var m=+new Intl.DateTimeFormat("en-u-ca-persian",{month:"numeric",timeZone:"Asia/Tehran"}).format(new Date());z=m<=3?"spring":m<=6?"summer":m<=9?"autumn":"winter"}e.dataset.season=z;e.classList.add("js-reveal")}catch(x){}})()`
