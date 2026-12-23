import { BookOpen, GraduationCap, ListChecks } from "lucide-react";
import Image from "next/image";

const points = [
  { icon: BookOpen, text: "Lessons grouped by trimester and module number" },
  { icon: ListChecks, text: "Quizzes and exams for each section" },
  { icon: GraduationCap, text: "Grades appear after the teacher publishes them" },
];

export function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="grid min-h-screen lg:grid-cols-[5fr_6fr]">
      <aside className="hidden flex-col justify-between bg-gradient-to-br from-brand-800 to-brand-950 p-12 text-white lg:flex">
        <div className="flex items-center gap-4">
          <Image src="/tavhs-logo.png" alt="School seal" width={72} height={72} className="rounded-full bg-white" />
          <p className="max-w-52 text-sm font-medium text-brand-100">Tagboa Agricultural Vocational High School</p>
        </div>
        <div>
          <h2 className="text-4xl font-semibold leading-tight">
            TAVHS Learning Management <span className="text-gold-400">System</span>
          </h2>
          <ul className="mt-8 space-y-4">
            {points.map(({ icon: Icon, text }) => (
              <li key={text} className="flex items-center gap-3 text-brand-100">
                <span className="rounded-lg bg-white/10 p-2">
                  <Icon className="size-5 text-gold-300" />
                </span>
                {text}
              </li>
            ))}
          </ul>
        </div>
        <p className="text-xs text-brand-200">TAVHS</p>
      </aside>

      <main className="flex items-center justify-center px-4 py-10">
        <div className="w-full max-w-md">
          <div className="mb-8 flex items-center gap-3 lg:hidden">
            <Image src="/tavhs-logo.png" alt="School seal" width={48} height={48} className="rounded-full" />
            <span className="font-semibold">TAVHS Learning Management System</span>
          </div>
          {children}
        </div>
      </main>
    </div>
  );
}
