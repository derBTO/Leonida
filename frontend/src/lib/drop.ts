/**
 * Hinweis, wenn beim Hineinziehen keine Datei ankommt.
 * Typische Fälle: Datei auf einem externen Laufwerk ohne macOS-Freigabe für den Browser
 * (der Browser meldet „Files“, liefert aber keine), oder gezogen wurde nur ein Link/Vorschaubild
 * aus einer Webseite oder einem anderen Programm.
 */
export const DROP_NO_ACCESS =
  'Der Browser hat keine Datei bekommen. Liegt sie auf einem externen Laufwerk, fehlt ihm vermutlich die macOS-Freigabe ' +
  '(Systemeinstellungen → Datenschutz & Sicherheit → Dateien und Ordner). Datei erst z. B. auf den Schreibtisch kopieren oder die Freigabe erteilen.'
export const DROP_NO_FILE = 'Hier kam keine Datei an, nur ein Link oder Text. Bitte die Datei selbst aus dem Finder ziehen oder per Klick auswählen.'

type DropData = Pick<DataTransfer, 'files' | 'types'> | null | undefined

/** Text für den Hinweis, oder null, wenn mindestens eine Datei angekommen ist */
export function dropProblem(dt: DropData): string | null {
  if (dt?.files?.length) return null
  return [...(dt?.types ?? [])].includes('Files') ? DROP_NO_ACCESS : DROP_NO_FILE
}
