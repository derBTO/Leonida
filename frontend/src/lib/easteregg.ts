/** Darstellung von Eastereggs: eigenes Kartensymbol, unabhängig von der Pin-Art. */
export const EGG = {
  label: 'Easteregg',
  color: '#a3e635',
  /** Icon von BTO; svgLine bleibt als einfarbiges Symbol für sehr kleine Stellen */
  svg: `<img src="${import.meta.env.BASE_URL}icons/easteregg.webp" alt="" draggable="false">`,
  svgLine: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.5C8.2 2.5 5 9 5 14a7 7 0 0 0 14 0c0-5-3.2-11.5-7-11.5z"/><path d="m5.4 12.2 2.3-1.6 2.1 1.6 2.2-1.6 2.2 1.6 2.1-1.6 2.3 1.6"/></svg>',
}
