// The main links of each role. Students have none here.
export const linksByRole = {
    admin: [
        { name: 'Students', icon: 'bi-people-fill', route: 'students' },
        { name: 'Teachers', icon: 'bi-mortarboard-fill', route: 'teachers' },
        { name: 'Courses', icon: 'bi-book-fill', route: 'courses' },
        { name: 'Enrollments', icon: 'bi-person-plus-fill', route: 'enrollments' }
    ],
    teacher: [
        { name: 'Upload Material', icon: 'bi-upload', route: 'teacher.materials.upload' },
        { name: 'My Assignments', icon: 'bi-file-earmark-text-fill', route: 'teacher.assignments.index' }
    ]
};
