const dateFormatter = new Intl.DateTimeFormat("fa-IR", {
  dateStyle: "medium",
});

const dateTimeFormatter = new Intl.DateTimeFormat("fa-IR", {
  dateStyle: "medium",
  timeStyle: "short",
});

const numberFormatter = new Intl.NumberFormat("fa-IR");

const percentFormatter = new Intl.NumberFormat("fa-IR", {
  style: "percent",
  maximumFractionDigits: 1,
});

const secondFormatter = new Intl.NumberFormat("fa-IR", {
  style: "unit",
  unit: "second",
  maximumFractionDigits: 1,
});

const minuteFormatter = new Intl.NumberFormat("fa-IR", {
  style: "unit",
  unit: "minute",
  maximumFractionDigits: 1,
});

const millisecondFormatter = new Intl.NumberFormat("fa-IR", {
  style: "unit",
  unit: "millisecond",
  maximumFractionDigits: 0,
});

export function formatDate(value: string | null | undefined): string {
  if (!value) {
    return "—";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "—";
  }

  return dateFormatter.format(date);
}

export function formatDateTime(value: string | null | undefined): string {
  if (!value) {
    return "—";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "—";
  }

  return dateTimeFormatter.format(date);
}

export function formatNumber(value: number): string {
  return numberFormatter.format(value);
}

export function formatPercent(value: number | null | undefined): string {
  if (value === null || value === undefined) {
    return "—";
  }

  return percentFormatter.format(value / 100);
}

export function formatDuration(
  milliseconds: number | null | undefined,
): string {
  if (milliseconds === null || milliseconds === undefined) {
    return "—";
  }

  if (milliseconds < 1000) {
    return millisecondFormatter.format(milliseconds);
  }

  const seconds = milliseconds / 1000;

  if (seconds < 60) {
    return secondFormatter.format(seconds);
  }

  return minuteFormatter.format(seconds / 60);
}
