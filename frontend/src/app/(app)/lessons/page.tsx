"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { LessonBrowser } from "@/components/LessonBrowser";
import { buttonClass, PageHeader } from "@/components/ui";
import { useUser } from "@/lib/auth";

export default function LessonsPage() {
  const user = useUser();

  const [title, subtitle] = {
    STUDENT: ["Lessons", `All lessons for ${user.grade_level}`],
    TEACHER: ["My Lessons", "Add, update and remove the lessons you posted."],
    HEAD_TEACHER: [
      "Lesson Monitoring",
      user.subject_name ? `All ${user.subject_name} lessons` : "No subject is assigned to you yet.",
    ],
    PRINCIPAL: ["Lesson Monitoring", "All lessons school-wide"],
  }[user.role];

  return (
    <>
      <PageHeader
        title={title}
        subtitle={subtitle}
        actions={
          user.role === "TEACHER" && (
            <Link href="/lessons/new" className={buttonClass()}>
              <Plus className="size-4" /> Add lesson
            </Link>
          )
        }
      />
      <LessonBrowser />
    </>
  );
}
