/** How a designed invoice is printed: as designed, black and white, or small (A5). */
export const STYLES = ['colorful', 'classic', 'compact'] as const;
export type PaperStyle = (typeof STYLES)[number];
