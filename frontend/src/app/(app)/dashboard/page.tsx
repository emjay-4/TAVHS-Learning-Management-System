"use client";

import {
  BookOpen, CheckCircle2, ChevronRight, GraduationCap, ListChecks, MessageSquare, Plus, Users, type LucideIcon,
} from "lucide-react";
import Link from "next/link";
import { CommentCard } from "@/components/CommentCard";
import { LessonRow } from "@/components/LessonRow";
import { QuizRow } from "@/components/QuizInfo";
import { Alert, buttonClass, Card, EmptyState, PageHeader, Spinner } from "@/components/ui";
import { useUser } from "@/lib/auth";
import type { Comment, Lesson, Quiz, QuizStatus, Role } from "@/lib/types";
import { useData } from "@/lib/useData";

type StudentLessons = {
  subjects: { subject_id: number; subject: string; description: string | null; lessons: number }[];
  recent_lessons: Lesson[];
};

type StaffLessons = {
  stats: { lessons: number; open_comments: number; resolved_comments: number; teachers: number; subjects?: number };
  recent_lessons: Lesson[];
  open_comments: Comment[];
};

type QuizData = {
  stats?: { open: number; released: number };
  counts?: Record<QuizStatus, number>;
  essays_to_check?: number;
  quizzes: Quiz[];
};

type Tile = { label: string; value: number; href: string };

/** Grades are null for Head Teachers, who have no access to them. */
type Dashboard<L> = { lessons: L; quizzes: QuizData; grades: { tiles: Tile[] } | null };

export default function DashboardPage() {
  return useUser().role === "STUDENT" ? <StudentDashboard /> : <StaffDashboard />;
}

function StudentDashboard() {
  const user = useUser();
  const { data, error } = useData<Dashboard<StudentLessons>>("dashboard");

  return (
    <>
      <PageHeader title={`Hello, ${user.first_name}`} subtitle={`${user.grade_level} · Section ${user.section_name}`} />
      {user.section_outdated && (
        <div className="mb-4">
          <Alert>
            A new school year has started.{" "}
            <Link href="/profile" className="font-medium underline">
              Enter your new grade level and section
            </Link>
            .
          </Alert>
        </div>
      )}
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <div className="space-y-8">
          <section>
            <h2 className="mb-3 font-semibold">My subjects</h2>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {data.lessons.subjects.map((s) => (
                <Link key={s.subject_id} href={`/subjects/${s.subject_id}`} className="group">
                  <Card className="h-full overflow-hidden transition group-hover:-translate-y-0.5 group-hover:shadow-md">
                    <div className="h-1.5 bg-gradient-to-r from-brand-600 to-gold-400" />
                    <div className="p-5">
                      <h3 className="font-semibold text-slate-900 group-hover:text-brand-700">{s.subject}</h3>
                      <p className="mt-1 line-clamp-2 min-h-10 text-sm text-slate-500">{s.description}</p>
                      <p className="mt-4 flex items-center justify-between text-sm font-medium text-brand-700">
                        {s.lessons} {s.lessons === 1 ? "lesson" : "lessons"}
                        <ChevronRight className="size-4" />
                      </p>
                    </div>
                  </Card>
                </Link>
              ))}
            </div>
          </section>
          <section>
            <h2 className="mb-3 font-semibold">Newest lessons</h2>
            <Card className="overflow-hidden">
              {data.lessons.recent_lessons.length === 0 ? (
                <EmptyState title="No lessons posted yet" icon={BookOpen} />
              ) : (
                <ul className="divide-y divide-slate-100">
                  {data.lessons.recent_lessons.map((l) => (
                    <LessonRow key={l.lesson_id} lesson={l} />
                  ))}
                </ul>
              )}
            </Card>
          </section>
          <QuizzesAndGrades quizzes={data.quizzes} grades={data.grades} />
        </div>
      )}
    </>
  );
}

function quizTiles(role: Role, data: QuizData): Tile[] {
  const tile = (label: string, value: number, href: string) => ({ label, value, href });
  if (role === "STUDENT") {
    return [
      tile("Quizzes open now", data.stats!.open, "/my-quizzes"),
      tile("Released results", data.stats!.released, "/results"),
    ];
  }
  const c = data.counts!;
  if (role === "TEACHER") {
    return [
      tile("Drafts and returned", c.DRAFT + c.REVISION_REQUESTED + c.REJECTED, "/quizzes"),
      tile("Waiting for review", c.FOR_REVIEW, "/quizzes"),
      tile("Ready to publish", c.APPROVED, "/quizzes"),
      tile("Essays to check", data.essays_to_check ?? 0, "/essays"),
    ];
  }
  const href = role === "HEAD_TEACHER" ? "/review" : "/monitoring";
  return [
    tile("For review", c.FOR_REVIEW, href),
    tile("Approved", c.APPROVED, href),
    tile("Published", c.PUBLISHED, href),
    tile("Closed", c.CLOSED, href),
  ];
}

function Tiles({ tiles }: { tiles: Tile[] }) {
  return (
    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
      {tiles.map(({ label, value, href }) => (
        <Link key={label} href={href}>
          <Card className="p-4 hover:border-brand-600">
            <p className="text-2xl font-semibold text-brand-800">{value}</p>
            <p className="text-sm text-slate-500">{label}</p>
          </Card>
        </Link>
      ))}
    </div>
  );
}

function QuizzesAndGrades({ quizzes, grades }: { quizzes: QuizData; grades: { tiles: Tile[] } | null }) {
  const { role } = useUser();
  const student = role === "STUDENT";
  const heading = student ? "Open now" : role === "HEAD_TEACHER" ? "Waiting for your review" : "Recently changed quizzes";

  return (
    <>
      <section className="space-y-4">
        <h2 className="font-semibold">Quizzes</h2>
        <Tiles tiles={quizTiles(role, quizzes)} />
        <Card className="overflow-hidden">
          <h3 className="border-b border-slate-100 px-4 py-3 font-semibold">{heading}</h3>
          {quizzes.quizzes.length === 0 ? (
            <EmptyState title="Nothing here yet" icon={ListChecks} />
          ) : (
            <ul className="divide-y divide-slate-100">
              {quizzes.quizzes.map((q) => (
                <QuizRow
                  key={q.quiz_id}
                  quiz={q}
                  href={student ? `/my-quizzes/${q.quiz_id}` : `/quizzes/${q.quiz_id}`}
                  badge={student ? <span /> : undefined}
                />
              ))}
            </ul>
          )}
        </Card>
      </section>
      {grades && (
        <section className="space-y-4">
          <h2 className="font-semibold">Grades</h2>
          <Tiles tiles={grades.tiles} />
        </section>
      )}
    </>
  );
}

function StatCard({ label, value, icon: Icon, accent }: { label: string; value: number; icon: LucideIcon; accent?: boolean }) {
  return (
    <Card className="flex items-center gap-4 p-5">
      <span className={accent ? "rounded-lg bg-amber-100 p-3 text-amber-700" : "rounded-lg bg-brand-50 p-3 text-brand-700"}>
        <Icon className="size-6" />
      </span>
      <div>
        <p className="text-2xl font-semibold leading-tight">{value}</p>
        <p className="text-sm text-slate-500">{label}</p>
      </div>
    </Card>
  );
}

function StaffDashboard() {
  const user = useUser();
  const { data, error, reload } = useData<Dashboard<StaffLessons>>("dashboard");
  const teacher = user.role === "TEACHER";

  return (
    <>
      <PageHeader
        title={`Hello, ${user.first_name} ${teacher ? "" : user.last_name}`.trim()}
        subtitle={
          user.role === "HEAD_TEACHER"
            ? (user.subject_name ? `${user.subject_name} overview` : "No subject is assigned to you yet.")
            : teacher
              ? "Your lessons, quizzes and class records"
              : "School-wide overview"
        }
        actions={
          teacher && (
            <Link href="/lessons/new" className={buttonClass()}>
              <Plus className="size-4" /> Add lesson
            </Link>
          )
        }
      />
      {error && <Alert>{error}</Alert>}
      {!data ? (
        !error && <Spinner />
      ) : (
        <div className="space-y-6">
          <h2 className="font-semibold">Lessons</h2>
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Open comments" value={data.lessons.stats.open_comments} icon={MessageSquare} accent />
            <StatCard label="Lessons" value={data.lessons.stats.lessons} icon={BookOpen} />
            <StatCard label="Resolved comments" value={data.lessons.stats.resolved_comments} icon={CheckCircle2} />
            {teacher ? (
              <StatCard label="Classes (subject + grade)" value={data.lessons.stats.subjects ?? 0} icon={GraduationCap} />
            ) : (
              <StatCard label="Teachers posting" value={data.lessons.stats.teachers} icon={Users} />
            )}
          </div>

          <div className="grid items-start gap-6 lg:grid-cols-2">
            <Card className="overflow-hidden">
              <h2 className="border-b border-slate-100 px-4 py-3 font-semibold">Recently updated lessons</h2>
              {data.lessons.recent_lessons.length === 0 ? (
                <EmptyState title="No lessons yet" icon={BookOpen} />
              ) : (
                <ul className="divide-y divide-slate-100">
                  {data.lessons.recent_lessons.map((l) => (
                    <LessonRow key={l.lesson_id} lesson={l} />
                  ))}
                </ul>
              )}
            </Card>
            <Card>
              <h2 className="border-b border-slate-100 px-4 py-3 font-semibold">Open comments</h2>
              {data.lessons.open_comments.length === 0 ? (
                <EmptyState title="Nothing open" icon={CheckCircle2} />
              ) : (
                <div className="divide-y divide-slate-100">
                  {data.lessons.open_comments.map((c) => (
                    <CommentCard key={c.comment_id} comment={c} showLesson canResolve={teacher} onResolved={reload} />
                  ))}
                </div>
              )}
            </Card>
          </div>
          <QuizzesAndGrades quizzes={data.quizzes} grades={data.grades} />
        </div>
      )}
    </>
  );
}
