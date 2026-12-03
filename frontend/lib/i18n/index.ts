import { fa } from "./fa";

export const dictionary = { fa } as const;

export type Locale = keyof typeof dictionary;

export const defaultLocale: Locale = "fa";

type Leaves<T> = {
  [K in keyof T & string]: T[K] extends string ? K : `${K}.${Leaves<T[K]>}`;
}[keyof T & string];

export type TranslationKey = Leaves<typeof fa>;

export function t(key: TranslationKey, locale: Locale = defaultLocale): string {
  const segments = key.split(".");
  let node: unknown = dictionary[locale];

  for (const segment of segments) {
    if (typeof node !== "object" || node === null || !(segment in node)) {
      return key;
    }
    node = (node as Record<string, unknown>)[segment];
  }

  return typeof node === "string" ? node : key;
}
