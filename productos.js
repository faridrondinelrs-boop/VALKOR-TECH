// =====================================================================
//  VALKOR TECH · Datos de la tienda
//  Edita este archivo para cambiar tus productos, precios y contactos.
// =====================================================================

// Número de WhatsApp: código de país + número, sin "+" ni espacios.
const WHATSAPP = "51962778223";

// Redes sociales (deja el enlace vacío "" para ocultar una red).
const SOCIALS = [
  { red: "tt", texto: "@valkor_tech", url: "https://www.tiktok.com/@valkor_tech" },
];

// Los productos ahora se cargan desde la base de datos vía la API.
// Este archivo conserva solo la configuración de la tienda.
let PRODUCTS = [];
// Orden de las categorías en el menú (las que no tengan productos se ocultan solas).
// Las categorías se cargan desde la base de datos; no se hardcodean aquí.
let CATS = [];
