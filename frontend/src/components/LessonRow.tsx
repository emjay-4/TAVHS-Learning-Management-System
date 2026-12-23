import { ChevronRight, Download, FileText } from "lucide-react";
import Link from "next/link";
import { formatDate, formatSize } from "@/lib/format";
import type { Lesson } from "@/lib/types";
import { Badge } from "./ui";

export function LessonRow({ lesson, showClass = true }: { lesson: Lesson; showClass?: boolean }) {
  return (
    <li className="group flex items-center gap-3 px-4 py-3 transition hover:bg-slate-50 sm:gap-4">
      <span className="flex size-11 shrink-0 flex-col items-center justify-center rounded-lg bg-brand-50 text-brand-700">
        {lesson.module_number ? (
          <>
            <span className="text-[10px] font-medium uppercase leading-none">Mod</span>
            <span className="text-base font-semibold leading-tight">{lesson.module_number}</span>
          </>
        ) : (
          <FileText className="size-5" />
        )}
      </span>

      <Link href={`/lessons/${lesson.lesson_id}`} className="min-w-0 flex-1">
        <p className="truncate font-medium text-slate-900 group-hover:text-brand-700">{lesson.title}</p>
        <p className="truncate text-xs text-slate-500">
          {showClass && `${lesson.subject} · ${lesson.grade_level} · `}
          {lesson.teacher} · SY {lesson.school_year} · {formatDate(lesson.updated_at)} · {formatSize(lesson.file_size)}
        </p>
      </Link>

      {lesson.deleted_at && <Badge tone="red">Deleted</Badge>}
      {!!lesson.open_comments && <Badge tone="amber">{lesson.open_comments} open</Badge>}

      <a
        href={`/api/lessons/${lesson.lesson_id}/file?download=1`}
        aria-label={`Download ${lesson.title}`}
        title="Download PDF"
        className="rounded-md p-2 text-slate-400 hover:bg-slate-100 hover:text-brand-700"
      >
        <Download className="size-4" />
      </a>
      <ChevronRight className="hidden size-4 text-slate-300 sm:block" />
    </li>
  );
}
