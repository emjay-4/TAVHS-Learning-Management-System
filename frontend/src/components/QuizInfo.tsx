import { CalendarClock, Clock, ListChecks, Repeat } from "lucide-react";
import Link from "next/link";
import { componentLabel, formatDateTime } from "@/lib/format";
import type { Quiz, QuizStatus } from "@/lib/types";
import { Badge } from "./ui";

const status: Record<QuizStatus, { label: string; tone: "gray" | "green" | "amber" | "red" }> = {
  DRAFT: { label: "Draft", tone: "gray" },
  FOR_REVIEW: { label: "For review", tone: "amber" },
  REVISION_REQUESTED: { label: "Revision requested", tone: "amber" },
  REJECTED: { label: "Rejected", tone: "red" },
  APPROVED: { label: "Approved", tone: "green" },
  PUBLISHED: { label: "Published", tone: "green" },
  CLOSED: { label: "Closed", tone: "gray" },
};

export const statusLabel = (s: QuizStatus) => status[s].label;

export const StatusBadge = ({ value }: { value: QuizStatus }) => (
  <Badge tone={status[value].tone}>{status[value].label}</Badge>
);

export const classLine = (q: Quiz) =>
  `${q.subject} · ${q.grade_level} ${q.sections.map((s) => s.section_name).join(", ")} · ${q.trimester}`;

export function QuizFacts({ quiz }: { quiz: Quiz }) {
  const facts = [
    { icon: CalendarClock, text: `${formatDateTime(quiz.opens_at)} to ${formatDateTime(quiz.closes_at)}` },
    { icon: Clock, text: `${quiz.time_limit_minutes} min` },
    { icon: Repeat, text: `${quiz.max_attempts} ${quiz.max_attempts === 1 ? "attempt" : "attempts"}` },
    { icon: ListChecks, text: `${quiz.question_count} questions, ${quiz.total_points} points · ${componentLabel[quiz.component]}` },
  ];
  return (
    <ul className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
      {facts.map(({ icon: Icon, text }) => (
        <li key={text} className="flex items-center gap-1.5">
          <Icon className="size-3.5" /> {text}
        </li>
      ))}
    </ul>
  );
}

export function QuizRow({
  quiz,
  href,
  badge,
  children,
}: {
  quiz: Quiz;
  href: string;
  badge?: React.ReactNode;
  children?: React.ReactNode;
}) {
  return (
    <li>
      <Link href={href} className="block px-5 py-4 hover:bg-slate-50">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <p className="font-medium text-slate-900">
            {quiz.title}
            {quiz.type === "EXAM" && <span className="ml-2 text-xs font-semibold text-brand-700">EXAM</span>}
          </p>
          {badge ?? <StatusBadge value={quiz.status} />}
        </div>
        <p className="mb-1.5 text-sm text-slate-600">
          {classLine(quiz)} · {quiz.teacher}
        </p>
        <QuizFacts quiz={quiz} />
        {children}
      </Link>
    </li>
  );
}
