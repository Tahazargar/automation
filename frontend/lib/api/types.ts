export type User = {
  id: number;
  name: string;
  email: string;
  created_at: string | null;
};

export type PaginationMeta = {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
};

export type PaginationLinks = {
  first: string | null;
  last: string | null;
  prev: string | null;
  next: string | null;
};

export type CrawlRunStatus =
  "pending" | "running" | "completed" | "failed" | "aborted";

export type CrawlTrigger = "manual" | "scheduled";

export type CrawlService = {
  id: number;
  key: string;
  name: string;
  driver: string;
  schedule: string | null;
  enabled: boolean;
  settings: Record<string, unknown>;
  last_synced_at: string | null;
};

export type CrawlRun = {
  id: number;
  service_key: string;
  service_name: string;
  trigger: CrawlTrigger;
  driver: string;
  status: CrawlRunStatus;
  targets_total: number;
  targets_processed: number;
  items_found: number;
  items_new: number;
  items_updated: number;
  errors_count: number;
  error_message: string | null;
  started_at: string | null;
  finished_at: string | null;
  duration_ms: number | null;
  created_at: string;
};

export type CrawlRunLog = {
  id: number;
  level: string;
  message: string;
  context: Record<string, unknown>;
  created_at: string | null;
};

export type DashboardStats = {
  services_total: number;
  services_enabled: number;
  runs_total: number;
  runs_today: number;
  active_runs: number;
  items_new_total: number;
  success_rate: number | null;
};

export type CrawlItem = {
  id: number;
  service_key: string;
  unique_key: string;
  payload: Record<string, unknown>;
  source_url: string | null;
  first_seen_at: string | null;
  last_seen_at: string | null;
};

export type ExportFormat = "csv" | "xlsx";

export type ExportStatus = "pending" | "processing" | "completed" | "failed";

export type Export = {
  id: number;
  format: ExportFormat;
  status: ExportStatus;
  file_name: string | null;
  rows_count: number;
  error_message: string | null;
  created_at: string | null;
  finished_at: string | null;
  download_url: string | null;
};

export type NotificationChannel = "telegram" | "email";

export type NotificationSetting = {
  channel: NotificationChannel;
  enabled: boolean;
  telegram_chat_id: string | null;
};
