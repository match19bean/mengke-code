<x-filament-panels::page>
    <form
        x-data="{
            courseOptions: @js($this->courseOptions),
            courseBundleOptions: @js($this->courseBundleOptions),
            studentOptions: @js($this->studentOptions),
            studentSearchIndex: @js($this->studentSearchIndex),
            courseBundleCourseIds: @js($this->courseBundleCourseIds),
            courseIds: @js($this->courseIds),
            courseBundleIds: @js($this->courseBundleIds),
            studentIds: @js($this->studentIds),
            courseSearch: '',
            courseBundleSearch: '',
            studentSearch: '',
            coursePage: 1,
            courseBundlePage: 1,
            studentPage: 1,
            perPage: 18,
            selectedCourseLabels: {},
            selectedCourseBundleLabels: {},
            selectedStudentLabels: {},
            submitting: false,
            init() {
                this.courseIds.forEach((id) => {
                    if (this.courseOptions[id] !== undefined) {
                        this.selectedCourseLabels[id] = this.courseOptions[id];
                    }
                });

                this.courseBundleIds.forEach((id) => {
                    if (this.courseBundleOptions[id] !== undefined) {
                        this.selectedCourseBundleLabels[id] = this.courseBundleOptions[id];
                    }
                });

                this.studentIds.forEach((id) => {
                    if (this.studentOptions[id] !== undefined) {
                        this.selectedStudentLabels[id] = this.studentOptions[id];
                    }
                });

                this.$watch('courseSearch', () => {
                    this.coursePage = 1;
                });

                this.$watch('courseBundleSearch', () => {
                    this.courseBundlePage = 1;
                });

                this.$watch('studentSearch', () => {
                    this.studentPage = 1;
                });
            },
            hasSelected(list, id) {
                return list.includes(id);
            },
            get filteredCourses() {
                const keyword = this.courseSearch.trim().toLowerCase();

                return Object.entries(this.courseOptions)
                    .map(([id, title]) => ({ id: Number(id), title }))
                    .filter((course) => keyword === '' || String(course.title).toLowerCase().includes(keyword));
            },
            get filteredCourseBundles() {
                const keyword = this.courseBundleSearch.trim().toLowerCase();

                return Object.entries(this.courseBundleOptions)
                    .map(([id, title]) => ({ id: Number(id), title }))
                    .filter((bundle) => keyword === '' || String(bundle.title).toLowerCase().includes(keyword));
            },
            get filteredStudents() {
                const keyword = this.studentSearch.trim().toLowerCase();

                return Object.entries(this.studentOptions)
                    .map(([id, label]) => {
                        const studentId = Number(id);
                        const meta = this.studentSearchIndex[id] ?? { student_no: '', display_name: '', email: '' };

                        return {
                            id: studentId,
                            label,
                            student_no: String(meta.student_no ?? ''),
                            display_name: String(meta.display_name ?? ''),
                            email: String(meta.email ?? ''),
                        };
                    })
                    .filter((student) => {
                        if (keyword === '') {
                            return true;
                        }

                        return [student.display_name, student.student_no, student.email]
                            .some((value) => value.toLowerCase().includes(keyword));
                    });
            },
            paginate(items, page) {
                const start = (page - 1) * this.perPage;

                return items.slice(start, start + this.perPage);
            },
            get courseTotalPages() {
                return Math.max(1, Math.ceil(this.filteredCourses.length / this.perPage));
            },
            get courseBundleTotalPages() {
                return Math.max(1, Math.ceil(this.filteredCourseBundles.length / this.perPage));
            },
            get studentTotalPages() {
                return Math.max(1, Math.ceil(this.filteredStudents.length / this.perPage));
            },
            get pagedCourses() {
                return this.paginate(this.filteredCourses, this.coursePage);
            },
            get pagedCourseBundles() {
                return this.paginate(this.filteredCourseBundles, this.courseBundlePage);
            },
            get pagedStudents() {
                return this.paginate(this.filteredStudents, this.studentPage);
            },
            prevCoursePage() {
                this.coursePage = Math.max(1, this.coursePage - 1);
            },
            nextCoursePage() {
                this.coursePage = Math.min(this.courseTotalPages, this.coursePage + 1);
            },
            prevCourseBundlePage() {
                this.courseBundlePage = Math.max(1, this.courseBundlePage - 1);
            },
            nextCourseBundlePage() {
                this.courseBundlePage = Math.min(this.courseBundleTotalPages, this.courseBundlePage + 1);
            },
            prevStudentPage() {
                this.studentPage = Math.max(1, this.studentPage - 1);
            },
            nextStudentPage() {
                this.studentPage = Math.min(this.studentTotalPages, this.studentPage + 1);
            },
            getBundleLabel(bundleId) {
                return this.selectedCourseBundleLabels[bundleId] ?? this.courseBundleOptions[bundleId] ?? `課程包 #${bundleId}`;
            },
            toggleCourse(id, label) {
                const list = this.courseIds;

                if (list.includes(id)) {
                    this.courseIds = list.filter((item) => item !== id);
                    delete this.selectedCourseLabels[id];

                    return;
                }

                this.courseIds = [...list, id];
                this.selectedCourseLabels[id] = label;
            },
            toggleCourseBundle(id, label) {
                const list = this.courseBundleIds;

                if (list.includes(id)) {
                    this.courseBundleIds = list.filter((item) => item !== id);
                    delete this.selectedCourseBundleLabels[id];

                    return;
                }

                this.courseBundleIds = [...list, id];
                this.selectedCourseBundleLabels[id] = label;
            },
            toggleStudent(id, label) {
                const list = this.studentIds;

                if (list.includes(id)) {
                    this.studentIds = list.filter((item) => item !== id);
                    delete this.selectedStudentLabels[id];

                    return;
                }

                this.studentIds = [...list, id];
                this.selectedStudentLabels[id] = label;
            },
            remove(listName, id) {
                this[listName] = this[listName].filter((item) => item !== id);

                if (listName === 'studentIds') {
                    delete this.selectedStudentLabels[id];
                }

                if (listName === 'courseIds') {
                    delete this.selectedCourseLabels[id];
                }

                if (listName === 'courseBundleIds') {
                    delete this.selectedCourseBundleLabels[id];
                }
            },
            get resolvedCourseOptions() {
                const resolvedIds = [...this.courseIds];

                this.courseBundleIds.forEach((bundleId) => {
                    (this.courseBundleCourseIds[bundleId] ?? []).forEach((courseId) => {
                        if (!resolvedIds.includes(courseId)) {
                            resolvedIds.push(courseId);
                        }
                    });
                });

                return resolvedIds
                    .reduce((carry, id) => {
                        carry[id] = this.selectedCourseLabels[id] ?? this.courseOptions[id] ?? `課程 #${id}`;

                        return carry;
                    }, {});
            },
            get resolvedCoursesForConfirm() {
                return Object.entries(this.resolvedCourseOptions)
                    .map(([id, title]) => {
                        const courseId = Number(id);
                        const sourceBundles = this.courseBundleIds
                            .filter((bundleId) => (this.courseBundleCourseIds[bundleId] ?? []).includes(courseId))
                            .map((bundleId) => this.getBundleLabel(bundleId));

                        return {
                            id: courseId,
                            title,
                            sourceBundles,
                        };
                    })
                    .sort((a, b) => String(a.title).localeCompare(String(b.title), 'zh-Hant'));
            },
            async submitBindings() {
                this.submitting = true;
                try {
                    await $wire.bindCoursesFromClient(this.courseIds, this.courseBundleIds, this.studentIds);
                } finally {
                    this.submitting = false;
                }
            }
        }"
    >
        {{ $this->form }}
    </form>
</x-filament-panels::page>
